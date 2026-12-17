<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockCounts\Actions;

use App\Enums\MaterialKind;
use App\Enums\MaterialUnit;
use App\Exceptions\Inventory\StockCountException;
use App\Filament\Resources\StockCounts\StockCountResource;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\MissingPrerequisite;
use App\Models\StockCountSession;
use App\Models\User;
use App\Services\Inventory\StockCountService;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Start, count, remove, approve and cancel of a count session. Every step needs adjust_stock, checked again in the action;
 * approving also needs approve_stock_count (ADR 0321).
 */
final class StockCountActions
{
    public static function start(): Action
    {
        return Action::make('startCount')
            ->label(__('admin_operations.stock_count.start'))
            ->visible(static fn (): bool => self::allowed())
            ->schema([Textarea::make('note')->label(__('admin.orders.note'))->maxLength(500)])
            ->action(static function (Action $action, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && self::allowed(), 403);
                $publicId = app(StockCountService::class)->start(filled($data['note'] ?? null) ? (string) $data['note'] : null, $actor->id);
                $action->redirect(StockCountResource::getUrl('view', ['record' => StockCountSession::query()->where('public_id', $publicId)->firstOrFail()]));
            });
    }

    /**
     * @return list<Action>
     */
    public static function steps(): array
    {
        return [self::countLine(), self::countMany(), self::removeLine(), self::approve(), self::cancel()];
    }

    private static function countLine(): Action
    {
        $action = Action::make('countLine')
            ->label(__('admin_operations.stock_count.add_line'))
            ->visible(static fn (StockCountSession $record): bool => self::isOpen($record));

        return MissingPrerequisite::guardAction($action, MissingPrerequisite::hasMaterial(...), MissingPrerequisite::material(), [
            Select::make('material_id')->label(__('admin.materials.code'))->required()->searchable()->live()
                ->afterStateUpdated(static fn (Set $set): mixed => $set('lot_id', null))
                ->options(static fn (): array => DB::table('materials')->where('is_active', true)->orderBy('code_key')->get(['id', 'code_key', 'name'])->mapWithKeys(static fn (stdClass $row): array => [(int) $row->id => $row->code_key.' · '.$row->name])->all()),
            Select::make('lot_id')->label(__('admin.purchasing.lot_code'))->placeholder(__('admin_operations.stock_count.unlotted'))
                ->options(static fn (Get $get): array => DB::table('material_lots')->where('material_id', (int) $get('material_id'))->orderBy('lot_code')->pluck('lot_code', 'id')->all()),
            QuantityInput::base(TextInput::make('quantity')->label(__('admin_operations.stock_count.counted_base'))->required()->integer()->minValue(0)->maxValue(config()->integer('inventory.max_quantity')), static fn (Get $get): ?MaterialUnit => QuantityInput::ofMaterial($get('material_id'))),
        ])
            ->action(static fn (StockCountSession $record, array $data) => self::run($record, static fn (User $actor) => app(StockCountService::class)->count($record->public_id, (int) $data['material_id'], filled($data['lot_id'] ?? null) ? (int) $data['lot_id'] : null, (int) $data['quantity'], $actor->id), 'counted_done'));
    }

    /**
     * Many materials of one kind in one window; a material left empty is not counted.
     */
    private static function countMany(): Action
    {
        $action = Action::make('countMany')
            ->label(__('order_ops.stock.count_many'))
            ->color('gray')
            ->visible(static fn (StockCountSession $record): bool => self::isOpen($record));

        return MissingPrerequisite::guardAction($action, MissingPrerequisite::hasMaterial(...), MissingPrerequisite::material(), [
            Select::make('kind')->label(__('admin.materials.kind'))->required()->live()->options(EnumOptions::for(MaterialKind::class)),
            Fieldset::make(__('order_ops.stock.counted_quantities'))->contained(false)->columns(2)
                ->visible(static fn (Get $get): bool => filled($get('kind')))
                ->schema(static fn (Get $get): array => DB::table('materials')->where('kind', (string) $get('kind'))->whereIn('is_active', [true])->whereIn('has_lot_tracking', [false])->orderBy('code_key')
                    ->limit(config()->integer('panel_limits.stock_counts.bulk_lines'))->get(['id', 'code_key', 'name', 'unit'])
                    ->map(static fn (stdClass $material): TextInput => QuantityInput::base(TextInput::make('counted.'.$material->id)->label($material->code_key.' · '.$material->name)->integer()->minValue(0)->maxValue(config()->integer('inventory.max_quantity')), static fn (): string => (string) $material->unit))
                    ->all()),
        ])
            ->action(static fn (StockCountSession $record, array $data) => self::run($record, static fn (User $actor) => app(StockCountService::class)->countMany($record->public_id, array_map(intval(...), array_filter((array) ($data['counted'] ?? []), is_numeric(...))), $actor->id), 'counted_done'));
    }

    private static function removeLine(): Action
    {
        return Action::make('removeLine')
            ->label(__('admin_operations.stock_count.remove_line'))
            ->color('gray')
            ->visible(static fn (StockCountSession $record): bool => self::isOpen($record) && DB::table('stock_count_lines')->where('stock_count_session_id', $record->id)->exists())
            ->schema([
                Select::make('line_id')->label(__('admin_operations.stock_count.line'))->required()
                    ->options(static fn (StockCountSession $record): array => array_column(array_map(static fn (array $line): array => ['id' => $line['line_id'], 'label' => $line['code'].($line['lot_code'] === null ? '' : ' · '.$line['lot_code'])], app(StockCountService::class)->preview($record->id)), 'label', 'id')),
            ])
            ->action(static fn (StockCountSession $record, array $data) => self::run($record, static fn () => app(StockCountService::class)->remove($record->public_id, (int) $data['line_id']), 'removed'));
    }

    private static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('admin_operations.stock_count.approve'))
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(static function (StockCountSession $record): string {
                $summary = app(StockCountService::class)->summary($record->id);

                return implode(' ', array_filter([
                    (string) __('order_ops.stock.count_summary', $summary),
                    $summary['large'] > 0 ? (string) __('stock_count_control.large_needs_second', ['count' => $summary['large']]) : null,
                    (string) __('admin_operations.stock_count.approve_hint'),
                ]));
            })
            ->visible(static fn (StockCountSession $record): bool => self::isOpen($record) && self::mayApprove())
            ->action(static function (StockCountSession $record): void {
                abort_unless(self::mayApprove(), 403);
                self::run($record, static fn (User $actor) => app(StockCountService::class)->approve($record->public_id, $actor->id), 'approved');
            });
    }

    private static function cancel(): Action
    {
        return Action::make('cancelCount')
            ->label(__('admin_operations.stock_count.cancel'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(static fn (StockCountSession $record): bool => self::isOpen($record))
            ->action(static fn (StockCountSession $record) => self::run($record, static fn (User $actor) => app(StockCountService::class)->cancel($record->public_id, $actor->id), 'cancelled'));
    }

    /**
     * @param  Closure(User): mixed  $step
     */
    private static function run(StockCountSession $record, Closure $step, string $done): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && self::allowed(), 403);

        try {
            $step($actor);
        } catch (StockCountException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->persistent()->send();

            return;
        }

        $record->refresh();
        Notification::make()->title(__('admin_operations.stock_count.'.$done))->success()->send();
    }

    private static function isOpen(StockCountSession $record): bool
    {
        return self::allowed() && StockCountSession::query()->whereKey($record->id)->value('status') === 'open';
    }

    public static function mayApprove(): bool
    {
        return (bool) Auth::user()?->can('approve_stock_count');
    }

    private static function allowed(): bool
    {
        return (bool) Auth::user()?->can('adjust_stock');
    }
}
