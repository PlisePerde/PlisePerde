<?php

declare(strict_types=1);

namespace App\Filament\Resources\MaterialShortages;

use App\Enums\MaterialShortageStatus;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\MaterialShortages\Pages\ListMaterialShortages;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Support\CatalogOptions;
use App\Filament\Support\WaitingQueue;
use App\Models\MaterialShortage;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Purchasing\BackorderAllocator;
use App\Services\Purchasing\PeggableLines;
use App\Services\Purchasing\ShortageDecisionData;
use App\Services\Purchasing\ShortageTotal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Backorder shortages at /admin/material-shortage/ (STK-34): see what customers wait for, cover it from arrived stock or cancel it
 * (docs/06-panels/blueprints/admin-material-shortage.md).
 */
final class MaterialShortageResource extends Resource implements WaitingQueue
{
    private const string PERMISSION = 'Update:MaterialShortage';

    #[\Override]
    protected static ?string $model = MaterialShortage::class;

    #[\Override]
    protected static ?string $slug = 'material-shortage';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->select('material_shortages.*')
            ->selectSub(DB::table('purchase_order_items as pi')->join('purchase_orders as po', 'po.id', '=', 'pi.purchase_order_id')->whereColumn('pi.id', 'material_shortages.purchase_order_item_id')->select('po.po_number'), 'pegged_po_number')
            ->with(['material:id,code_key,name,unit', 'order:id,public_id,order_number,promised_delivery_date,status']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('material.code_key')->label(__('shortage_admin.material'))->description(static fn (MaterialShortage $record): string => (string) $record->material?->name)->searchable()
                    ->url(static fn (MaterialShortage $record): ?string => $record->material !== null && MaterialResource::canEdit($record->material) ? MaterialResource::getUrl('edit', ['record' => $record->material]) : null),
                TextColumn::make('order.order_number')->label(__('shortage_admin.order'))->searchable()
                    ->url(static fn (MaterialShortage $record): ?string => $record->order !== null && OrderResource::canView($record->order) ? OrderResource::getUrl('view', ['record' => $record->order]) : null),
                TextColumn::make('quantity')->label(__('shortage_admin.quantity'))
                    ->formatStateUsing(static fn (int $state, MaterialShortage $record): string => self::quantity($record, $state))
                    ->summarize(Summarizer::make()->label(__('admin_queue_tables.total_open'))->using(static fn (QueryBuilder $query): string => app(ShortageTotal::class)->of($query))),
                TextColumn::make('expected_date')->label(__('shortage_admin.expected'))->date()->sortable()
                    ->color(static fn (MaterialShortage $record): ?string => $record->status === MaterialShortageStatus::Open && $record->expected_date->lt(Carbon::today()) ? 'danger' : null),
                TextColumn::make('free')->label(__('order_ops.shortage.free'))
                    ->state(static fn (MaterialShortage $record, ListMaterialShortages $livewire): string => self::quantity($record, $livewire->materialFacts($record->material_id)['free']))
                    ->description(static fn (MaterialShortage $record, ListMaterialShortages $livewire): ?string => self::coverable($record, $livewire->materialFacts($record->material_id)['free']) ? (string) __('order_ops.shortage.coverable') : null)
                    ->color(static fn (MaterialShortage $record, ListMaterialShortages $livewire): ?string => self::coverable($record, $livewire->materialFacts($record->material_id)['free']) ? 'success' : null),
                TextColumn::make('promise')->label(__('order_ops.shortage.promise'))->date()->placeholder('—')
                    ->state(static fn (MaterialShortage $record): ?string => self::promisedDay($record))
                    // The material is expected after the day the customer was promised the whole order.
                    ->color(static fn (MaterialShortage $record): ?string => self::breaksPromise($record) ? 'danger' : null),
                TextColumn::make('incoming')->label(__('order_ops.shortage.incoming'))->badge()
                    ->state(static fn (MaterialShortage $record, ListMaterialShortages $livewire): string => self::incomingDate($livewire->incomingFor($record->material_id)))
                    ->description(static function (MaterialShortage $record, ListMaterialShortages $livewire): ?string {
                        $facts = $livewire->materialFacts($record->material_id);

                        return $facts['incoming'] === null ? null : $facts['incoming']['number'].' · '.$facts['incoming']['supplier'].' · '.__('order_ops.shortage.on_order', ['quantity' => self::quantity($record, $facts['on_order'])]);
                    })
                    ->color(static fn (MaterialShortage $record, ListMaterialShortages $livewire): string => $livewire->incomingFor($record->material_id) === null ? 'warning' : 'gray'),
                TextColumn::make('pegged_po_number')->label(__('order_ops.shortage.pegged'))->placeholder('—'),
                TextColumn::make('lead_days')->label(__('shortage_admin.lead_days')),
                TextColumn::make('status')->label(__('shortage_admin.status'))->badge(),
                TextColumn::make('created_at')->label(__('shortage_admin.created'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id')
            ->emptyStateHeading(__('shortage_admin.empty'))
            ->emptyStateDescription(__('shortage_admin.empty_description'))
            // A total only means something per material: staff group by it to read the sums.
            ->groups([Group::make('material_id')->label(__('shortage_admin.material'))->getTitleFromRecordUsing(static fn (MaterialShortage $record): string => trim($record->material?->code_key.' · '.$record->material?->name, ' ·'))])
            ->filters([
                SelectFilter::make('status')->label(__('shortage_admin.status'))->default(MaterialShortageStatus::Open->value)->options(EnumOptions::for(MaterialShortageStatus::class)),
                SelectFilter::make('material_id')->label(__('shortage_admin.material'))->searchable()
                    ->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::materials($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::materialLabel($value)),
            ])
            ->recordActions([
                self::allocateAction(),
                self::pegAction(),
                self::cancelAction(),
            ]);
    }

    public static function getNavigationBadge(): ?string
    {
        $open = self::waitingQuery()->count();

        return $open > 0 ? (string) $open : null;
    }

    /**
     * The records that wait for staff: what the menu badge counts and the dashboard card ages.
     *
     * @return Builder<MaterialShortage>
     */
    public static function waitingQuery(): Builder
    {
        return MaterialShortage::query()->where('status', MaterialShortageStatus::Open->value);
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getPages(): array
    {
        return ['index' => ListMaterialShortages::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.material_shortage');
    }

    public static function getPluralModelLabel(): string
    {
        return __('shortage_admin.title');
    }

    /**
     * @param  array{date: string|null, number: string}|null  $incoming
     */
    private static function incomingDate(?array $incoming): string
    {
        if ($incoming === null) {
            return (string) __('order_ops.shortage.not_ordered');
        }

        return $incoming['date'] === null ? (string) __('order_ops.shortage.no_date') : Carbon::parse($incoming['date'])->format(config()->string('regional.date_format'));
    }

    private static function quantity(MaterialShortage $record, int $quantity): string
    {
        $material = $record->material;

        return $material === null ? (string) $quantity : MaterialQuantity::format($quantity, $material->unit);
    }

    private static function promisedDay(MaterialShortage $record): ?string
    {
        $day = $record->order?->getAttribute('promised_delivery_date');

        return $day === null ? null : substr((string) $day, 0, 10);
    }

    private static function breaksPromise(MaterialShortage $record): bool
    {
        $day = self::promisedDay($record);

        return $day !== null && $record->status === MaterialShortageStatus::Open && $record->expected_date->toDateString() > $day;
    }

    private static function coverable(MaterialShortage $record, int $free): bool
    {
        return $record->status === MaterialShortageStatus::Open && $free >= $record->quantity;
    }

    /**
     * Said before the click: the step works on every open shortage of the material, and these are the orders it would serve.
     */
    private static function preview(MaterialShortage $record, ListMaterialShortages $livewire): string
    {
        $served = app(ShortageDecisionData::class)->servedNow($record->material_id);

        return __('shortage_admin.allocate_confirm').' '.__('order_ops.shortage.free_now', ['quantity' => self::quantity($record, $livewire->materialFacts($record->material_id)['free'])]).' '
            .($served === [] ? __('order_ops.shortage.serves_none') : __('order_ops.shortage.serves', ['count' => count($served), 'orders' => implode(', ', array_slice($served, 0, 10))]));
    }

    private static function allocateAction(): Action
    {
        return Action::make('allocate')
            ->label(__('shortage_admin.allocate'))
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(static fn (MaterialShortage $record, ListMaterialShortages $livewire): string => self::preview($record, $livewire))
            ->visible(static fn (MaterialShortage $record): bool => $record->status === MaterialShortageStatus::Open && (bool) Auth::user()?->can(self::PERMISSION))
            ->action(static function (MaterialShortage $record): void {
                $actor = self::actor();

                if ($record->fresh()?->status !== MaterialShortageStatus::Open) {
                    Notification::make()->title(__('shortage_admin.not_allowed'))->warning()->send();

                    return;
                }

                $covered = app(BackorderAllocator::class)->allocate($record->material_id);
                app(AuditLogger::class)->record('purchasing', 'shortage_allocated', 'Material shortages allocated for material', ['material_id' => $record->material_id, 'triggered_by_shortage' => $record->id, 'covered' => $covered], $record, $actor);

                if ($covered === 0) {
                    Notification::make()->title(__('order_ops.shortage.nothing_covered'))->body(__('order_ops.shortage.nothing_covered_reason'))->warning()->send();

                    return;
                }

                Notification::make()->title(__('shortage_admin.allocated', ['count' => $covered]))->success()->send();
            });
    }

    private static function pegAction(): Action
    {
        return Action::make('peg')
            ->label(__('order_ops.shortage.peg'))
            ->color('gray')
            ->modalDescription(__('order_ops.shortage.peg_help'))
            ->schema(static fn (MaterialShortage $record): array => [
                Select::make('purchase_order_item_id')->label(__('order_ops.shortage.peg_line'))->required()
                    ->options(static fn (): array => $record->material === null ? [] : app(PeggableLines::class)->for($record->material_id, $record->material->unit)),
            ])
            ->visible(static fn (MaterialShortage $record): bool => $record->status === MaterialShortageStatus::Open && (bool) Auth::user()?->can(self::PERMISSION))
            ->action(static function (MaterialShortage $record, array $data): void {
                self::actor();
                $done = app(BackorderAllocator::class)->peg($record->id, (int) $data['purchase_order_item_id']);
                $notification = Notification::make()->title(__('order_ops.shortage.'.($done ? 'pegged_done' : 'peg_failed')));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('shortage_admin.cancel'))
            ->color('danger')
            ->requiresConfirmation()
            // Cancelling is not covering: the order's need disappears together with the blocks it puts on production and packing.
            ->modalDescription(__('shortage_cancel.consequence'))
            ->schema([Textarea::make('reason')->label(__('shortage_cancel.reason'))->required()->maxLength(500)])
            ->visible(static fn (MaterialShortage $record): bool => $record->status === MaterialShortageStatus::Open && (bool) Auth::user()?->can(self::PERMISSION))
            ->action(static function (MaterialShortage $record, array $data): void {
                $actor = self::actor();
                $done = app(BackorderAllocator::class)->cancel($record->id);

                if ($done) {
                    app(AuditLogger::class)->record('purchasing', 'shortage_cancelled', 'Material shortage cancelled', ['material_id' => $record->material_id, 'order_id' => $record->order_id, 'quantity' => $record->quantity, 'reason' => (string) $data['reason']], $record, $actor);
                }

                $notification = Notification::make()->title(__('shortage_admin.'.($done ? 'cancelled' : 'not_allowed')));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    private static function actor(): User
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can(self::PERMISSION), 403);

        return $actor;
    }
}
