<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Exceptions\Purchasing\PurchasingException;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Purchasing\DraftedMaterials;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\Purchasing\PurchaseSuggestions;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;

/**
 * Purchase suggestions per preferred supplier (docs/06-panels/blueprints/admin-purchasing.md, SAT-22…SAT-25). Anyone who may
 * see purchase orders sees the list; turning a supplier's suggestions into a draft order needs the right to create one, and
 * the draft is never sent by this page.
 */
final class PurchaseSuggestionsPage extends Page
{
    #[\Override]
    protected static ?string $slug = 'purchase-suggestion';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    /** One material's code when the page is opened from its alert; empty shows everything. */
    #[Url(as: 'material', except: '')]
    public string $focus = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('viewAny', PurchaseOrder::class);
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.suggestions.title');
    }

    public function getTitle(): string
    {
        return __('admin.suggestions.title');
    }

    public function getSubheading(): ?string
    {
        return $this->focus === '' ? null : (string) __('order_ops.stock.focused', ['code' => $this->focus]);
    }

    protected function getHeaderActions(): array
    {
        return [Action::make('showAll')->label(__('order_ops.stock.show_all'))->color('gray')->visible(fn (): bool => $this->focus !== '' && self::canAccess())->url(self::getUrl())];
    }

    public function content(Schema $schema): Schema
    {
        $groups = $this->groups();
        $unsupplied = $this->unsupplied();

        if ($this->focus !== '') {
            $matches = fn (array $item): bool => $item['code'] === $this->focus;
            $groups = array_values(array_filter(array_map(static fn (array $group): array => ['supplier_id' => $group['supplier_id'], 'supplier' => $group['supplier'], 'items' => array_values(array_filter($group['items'], $matches))], $groups), static fn (array $group): bool => $group['items'] !== []));
            $unsupplied = array_values(array_filter($unsupplied, $matches));
        }

        if ($groups === [] && $unsupplied === []) {
            return $schema->components([EmptyState::make(__('admin.suggestions.none'))->icon(Heroicon::OutlinedLightBulb)]);
        }

        return $schema->components([...array_map($this->supplierSection(...), $groups), ...($unsupplied === [] ? [] : [$this->unsuppliedSection($unsupplied)])]);
    }

    /**
     * Short materials no active supplier offers; they are listed and never turned into an order (SAT-24).
     *
     * @return list<array{material_id: int, code: string, name: string, unit: string, shortage: int}>
     */
    public function unsupplied(): array
    {
        abort_unless(self::canAccess(), 403);

        return app(PurchaseSuggestions::class)->analyse()['unsupplied'];
    }

    /**
     * @param  list<array{material_id: int, code: string, name: string, unit: string, shortage: int}>  $materials
     */
    private function unsuppliedSection(array $materials): Section
    {
        return Section::make(__('admin_operations.suggestions.unsupplied'))
            ->description(__('admin_operations.suggestions.unsupplied_hint'))
            ->schema([
                RepeatableEntry::make('unsupplied')
                    ->hiddenLabel()
                    ->state(array_map(static fn (array $item): array => ['label' => $item['code'].' '.$item['name'], 'shortage' => MaterialQuantity::format($item['shortage'], $item['unit'])], $materials))
                    ->table([TableColumn::make(__('admin.purchasing.price_material')), TableColumn::make(__('admin_operations.suggestions.shortage'))])
                    ->schema([TextEntry::make('label'), TextEntry::make('shortage')]),
            ]);
    }

    /**
     * @param  array{supplier_id: int, supplier: string, items: list<array{material_id: int, code: string, name: string, unit: string, available: int, on_order: int, quantity: int, base: int, lead_use: int, backorder: int, lead_days: int, shortage: int, rounded: bool, estimate_minor: int, currency_code: string}>}  $group
     */
    private function supplierSection(array $group): Section
    {
        $drafts = app(DraftedMaterials::class)->for(array_column($group['items'], 'material_id'));

        $costs = static fn (): bool => (bool) Auth::user()?->can('view_costs');

        return Section::make($group['supplier'])
            ->key('supplier_'.$group['supplier_id'])
            ->description(static fn (): ?string => $costs() ? SuggestionReading::total($group['items']) : null)
            ->schema([
                RepeatableEntry::make('items_'.$group['supplier_id'])
                    ->hiddenLabel()
                    ->state(array_map(fn (array $item): array => [
                        'drafted' => $this->draftedText($drafts[$item['material_id']] ?? [], $item['unit']),
                        'drafted_url' => $this->draftUrl($drafts[$item['material_id']] ?? []),
                        'label' => $item['code'].' '.$item['name'], 'available' => MaterialQuantity::format($item['available'], $item['unit']),
                        'on_order' => MaterialQuantity::format($item['on_order'], $item['unit']), 'quantity' => MaterialQuantity::format($item['quantity'], $item['unit']),
                        'reason' => SuggestionReading::reason($item), 'lead' => (string) __('order_ops.suggestions.lead_days', ['days' => $item['lead_days']]),
                        'estimate' => $costs() ? SuggestionReading::amount($item['estimate_minor'], $item['currency_code']) : null,
                    ], $group['items']))
                    ->table([
                        TableColumn::make(__('admin.purchasing.price_material')),
                        TableColumn::make(__('admin.suggestions.available')),
                        TableColumn::make(__('admin.suggestions.on_order')),
                        TableColumn::make(__('admin.suggestions.quantity')),
                        TableColumn::make(__('order_ops.suggestions.reason')),
                        TableColumn::make(__('order_ops.suggestions.lead_time')),
                        ...($costs() ? [TableColumn::make(__('order_ops.suggestions.estimate'))] : []),
                        TableColumn::make(__('order_ops.suggestions.drafted')),
                    ])
                    ->schema([
                        TextEntry::make('label'),
                        TextEntry::make('available'),
                        TextEntry::make('on_order'),
                        TextEntry::make('quantity'),
                        TextEntry::make('reason'),
                        TextEntry::make('lead'),
                        ...($costs() ? [TextEntry::make('estimate')] : []),
                        TextEntry::make('drafted')->placeholder('—')->color('warning')->url(static fn (Get $get): ?string => $get('drafted_url')),
                    ]),
            ])
            ->footer([
                Action::make('createDraft'.$group['supplier_id'])
                    ->label(__('admin.suggestions.create'))
                    ->visible(fn (): bool => $this->mayCreate())
                    ->modalDescription(fn (): string => $this->draftConfirmation(array_column($group['items'], 'material_id')))
                    // Every line is proposed ticked; the manager may leave lines out of the draft (SAT-24).
                    ->fillForm(['materials' => array_column($group['items'], 'material_id')])
                    ->schema([
                        CheckboxList::make('materials')->label(__('admin_operations.suggestions.lines'))->required()
                            ->options(array_column(array_map(static fn (array $item): array => ['id' => $item['material_id'], 'label' => $item['code'].' · '.MaterialQuantity::format($item['quantity'], $item['unit'])], $group['items']), 'label', 'id')),
                    ])
                    ->action(fn (array $data) => $this->createDraft($group['supplier_id'], array_values(array_map(intval(...), (array) $data['materials'])))),
            ]);
    }

    /**
     * @param  list<array{number: string, public_id: string, quantity: int}>  $drafts
     */
    private function draftedText(array $drafts, string $unit): ?string
    {
        return $drafts === [] ? null : implode(', ', array_map(static fn (array $draft): string => MaterialQuantity::format($draft['quantity'], $unit).' · '.$draft['number'], $drafts));
    }

    /**
     * @param  list<array{number: string, public_id: string, quantity: int}>  $drafts
     */
    private function draftUrl(array $drafts): ?string
    {
        $order = $drafts === [] ? null : PurchaseOrder::query()->where('public_id', array_last($drafts)['public_id'])->first();

        return $order instanceof PurchaseOrder && PurchaseOrderResource::canView($order) ? PurchaseOrderResource::getUrl('view', ['record' => $order]) : null;
    }

    /**
     * @param  list<int>  $materialIds
     */
    private function draftConfirmation(array $materialIds): string
    {
        $numbers = array_values(array_unique(array_column(array_merge([], ...array_values(app(DraftedMaterials::class)->for($materialIds))), 'number')));
        $confirm = __('admin.suggestions.confirm').' '.__('order_ops.suggestions.recalculated');

        return $numbers === [] ? $confirm : __('order_ops.suggestions.second_draft', ['numbers' => implode(', ', $numbers)]).' '.$confirm;
    }

    /**
     * @return list<array{supplier_id: int, supplier: string, items: list<array{material_id: int, code: string, name: string, unit: string, available: int, on_order: int, quantity: int, base: int, lead_use: int, backorder: int, lead_days: int, shortage: int, rounded: bool, estimate_minor: int, currency_code: string}>}>
     */
    public function groups(): array
    {
        abort_unless(self::canAccess(), 403);

        return app(PurchaseSuggestions::class)->compute();
    }

    public function mayCreate(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('create', PurchaseOrder::class);
    }

    /**
     * @param  list<int>|null  $materialIds  the chosen lines; null takes the whole group
     */
    public function createDraft(int $supplierId, ?array $materialIds = null): void
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && $actor->can('create', PurchaseOrder::class), 403);

        $group = collect(app(PurchaseSuggestions::class)->compute())->firstWhere('supplier_id', $supplierId);
        abort_if($group === null, 404);

        $quantities = [];

        foreach ($group['items'] as $item) {
            if ($materialIds === null || in_array($item['material_id'], $materialIds, true)) {
                $quantities[$item['material_id']] = $item['quantity'];
            }
        }

        try {
            $publicId = app(PurchaseOrderService::class)->create($supplierId, $quantities, null, $actor->id);
            $order = PurchaseOrder::query()->where('public_id', $publicId)->first();
            Notification::make()->title(__('admin.suggestions.created'))->success()
                ->actions($order instanceof PurchaseOrder && PurchaseOrderResource::canView($order) ? [Action::make('openDraft')->label(__('order_ops.suggestions.open_draft'))->url(PurchaseOrderResource::getUrl('view', ['record' => $order]))] : [])
                ->send();
        } catch (PurchasingException $exception) {
            Notification::make()->title($exception->userMessage())->danger()->send();
        }
    }
}
