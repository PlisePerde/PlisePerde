<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders;

use App\Enums\MaterialUnit;
use App\Enums\PurchaseOrderStatus;
use App\Exceptions\Purchasing\PurchasingException;
use App\Filament\Resources\PurchaseOrders\Actions\CancelRemainingAction;
use App\Filament\Resources\PurchaseOrders\Actions\EditDraftAction;
use App\Filament\Resources\PurchaseOrders\Actions\PurchaseOrderPdfAction;
use App\Filament\Resources\PurchaseOrders\Actions\ReverseReceiptAction;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Filament\Resources\PurchaseOrders\Pages\ViewPurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Schemas\OrderLineFields;
use App\Filament\Resources\PurchaseOrders\Schemas\ReceiptDetailFields;
use App\Filament\Schemas\EnumOptions;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\MissingPrerequisite;
use App\Filament\Support\RowLookup;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\User;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUnits;
use App\Services\Inventory\StockAlertService;
use App\Services\Localization\MoneyFormatter;
use App\Services\Purchasing\GoodsReceiptService;
use App\Services\Purchasing\PurchaseDeliveryWatch;
use App\Services\Purchasing\PurchaseLineSummary;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\Purchasing\PurchaseReceiptRows;
use App\Services\Purchasing\SupplierOrderAdvice;
use App\ValueObjects\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Purchase orders. Money is shown only with view_costs; every action re-checks its permission inside the action
 * (docs/06-panels/blueprints/admin-purchasing.md).
 */
final class PurchaseOrderResource extends Resource
{
    /** A receipt key is minted when the receive modal opens, so a double click or a resubmit repeats the same key and the service books the goods once. */
    private const string RECEIPT_KEY_PREFIX = 'ui:';

    #[\Override]
    protected static ?string $model = PurchaseOrder::class;

    #[\Override]
    protected static ?string $slug = 'purchase-order';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('items.material:id,code_key');
    }

    public static function table(Table $table): Table
    {
        $watch = app(PurchaseDeliveryWatch::class);

        return $table
            ->columns([
                TextColumn::make('po_number')->label(__('admin.purchasing.number'))->searchable(),
                TextColumn::make('supplier_name')->label(__('admin.purchasing.supplier')),
                TextColumn::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin.purchasing.statuses.'.$state)),
                TextColumn::make('expected_date')->label(__('admin.purchasing.expected'))->date()
                    ->color(static fn (PurchaseOrder $record): ?string => $watch->isOverdue($record->id) ? 'danger' : null),
                TextColumn::make('waiting')->label(__('order_ops.purchase.waiting'))->badge()->color('warning')->placeholder('—')
                    ->state(static fn (PurchaseOrder $record): ?string => $watch->customerWaits($record->id) ? (string) __('order_ops.purchase.customer_waits') : null),
                TextColumn::make('total_minor')->label(__('admin.orders.total'))->state(static fn (PurchaseOrder $record): string => self::money($record, $record->total_minor))->visible(static fn (): bool => self::allows('view_costs')),
            ])
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->addSelect(['supplier_name' => RowLookup::value('suppliers', 'name', 'purchase_orders', 'supplier_id')]))
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('admin_common.status'))->options(EnumOptions::for(PurchaseOrderStatus::class)),
                SelectFilter::make('supplier')->label(__('admin.purchasing.supplier'))->attribute('supplier_id')->searchable()->options(static fn (): array => DB::table('suppliers')->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([ViewAction::make(), ...self::stepActions()]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('admin.purchasing.orders'))->columns(3)->schema([
                TextEntry::make('po_number')->label(__('admin.purchasing.number')),
                TextEntry::make('status')->label(__('admin_common.status'))->badge()->formatStateUsing(static fn (string $state): string => __('admin.purchasing.statuses.'.$state)),
                TextEntry::make('supplier_name')->label(__('admin.purchasing.supplier'))->state(static fn (PurchaseOrder $record): string => (string) DB::table('suppliers')->where('id', $record->supplier_id)->value('name')),
                TextEntry::make('supplier_email')->label(__('admin.customers.email'))->placeholder('—')->state(static fn (PurchaseOrder $record): ?string => DB::table('suppliers')->where('id', $record->supplier_id)->value('email')),
                TextEntry::make('ordered_at')->label(__('purchase_detail.ordered_at'))->dateTime()->placeholder('—'),
                TextEntry::make('expected_date')->label(__('admin.purchasing.expected'))->date()->placeholder('—')
                    // Without a day of its own the order shows the earliest day of its lines, so the header never says "—" above lines that carry a date (TD-227).
                    ->state(static fn (PurchaseOrder $record): mixed => $record->expected_date ?? $record->items()->whereNotNull('expected_date')->min('expected_date')),
                TextEntry::make('total_minor')->label(__('admin.orders.total'))->state(static fn (PurchaseOrder $record): string => self::money($record, $record->total_minor))->visible(static fn (): bool => self::allows('view_costs')),
            ]),
            Section::make(__('admin.purchasing.lines'))->schema([
                RepeatableEntry::make('items')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(config()->integer('panel_limits.purchase_orders.max_lines'))->schema([
                    TextEntry::make('material.code_key')->label(__('admin.materials.code')),
                    TextEntry::make('ordered_qty')->label(__('admin.purchasing.ordered'))->formatStateUsing(static fn (int $state, PurchaseOrderItem $record): string => self::quantity($record->material_id, $state)),
                    TextEntry::make('received_qty')->label(__('admin.purchasing.received'))->formatStateUsing(static fn (int $state, PurchaseOrderItem $record): string => self::quantity($record->material_id, $state)),
                    TextEntry::make('cancelled_qty')->label(__('purchase_detail.cancelled'))->formatStateUsing(static fn (int $state, PurchaseOrderItem $record): string => self::quantity($record->material_id, $state)),
                    TextEntry::make('remaining')->label(__('purchase_detail.remaining'))->state(static fn (PurchaseOrderItem $record): string => self::quantity($record->material_id, max(0, $record->ordered_qty - $record->received_qty - (int) $record->getAttribute('cancelled_qty')))),
                    TextEntry::make('expected_date')->label(__('admin_operations.purchase.line_expected'))->date(),
                    TextEntry::make('unit_price_minor')->label(__('order_ops.totals.unit_price'))->state(static fn (PurchaseOrderItem $record): string => self::money($record->purchaseOrder, $record->unit_price_minor))->visible(static fn (): bool => self::allows('view_costs')),
                    TextEntry::make('line_total_minor')->label(__('admin.orders.line_total'))->state(static fn (PurchaseOrderItem $record): string => self::money($record->purchaseOrder, $record->line_total_minor))->visible(static fn (): bool => self::allows('view_costs')),
                ]),
            ]),
            Section::make(__('purchase_detail.receipts'))->schema([
                RepeatableEntry::make('receipt_rows')->hiddenLabel()->contained(false)->columns(4)->maxItemsForProcessing(100)
                    ->placeholder(__('purchase_detail.no_receipts'))
                    ->state(static fn (PurchaseOrder $record): array => app(PurchaseReceiptRows::class)->of($record->id))
                    ->schema([
                        TextEntry::make('received_at')->label(__('purchase_detail.received_at')),
                        TextEntry::make('received_by')->label(__('purchase_detail.received_by')),
                        TextEntry::make('delivery_note')->label(__('admin_operations.receipt.delivery_note')),
                        TextEntry::make('reversal')->label(__('purchase_detail.reversal')),
                        TextEntry::make('lines')->label(__('admin.purchasing.lines'))->listWithLineBreaks()->columnSpanFull(),
                        TextEntry::make('note')->label(__('admin.orders.note'))->columnSpanFull(),
                    ]),
            ]),
        ]);
    }

    private static function quantity(int $materialId, int $quantity): string
    {
        $unit = app(MaterialUnits::class)->of($materialId);

        return $unit === null ? (string) $quantity : MaterialQuantity::format($quantity, $unit);
    }

    private static function unitOfItem(mixed $itemId): ?MaterialUnit
    {
        return QuantityInput::ofMaterial(is_numeric($itemId) ? DB::table('purchase_order_items')->where('id', (int) $itemId)->value('material_id') : null);
    }

    public static function createOrderAction(): Action
    {
        $action = Action::make('createOrder')
            ->label(__('admin.purchasing.new_order'))
            ->visible(static fn (): bool => self::allows('create', PurchaseOrder::class));

        return MissingPrerequisite::guard($action, [[MissingPrerequisite::hasSupplier(...), MissingPrerequisite::supplier()], [MissingPrerequisite::hasMaterial(...), MissingPrerequisite::material()]], [
            Select::make('supplier_id')->label(__('admin.purchasing.supplier'))->required()->live()->options(static fn (): array => DB::table('suppliers')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()),
            ...OrderLineFields::make(),
        ])
            ->action(static function (array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('create', PurchaseOrder::class), 403);

                $lines = OrderLineFields::read($data);

                try {
                    app(PurchaseOrderService::class)->create((int) $data['supplier_id'], $lines['quantities'], $lines['expected'], $actor->id, $lines['dates']);
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                Notification::make()->title(__('admin.purchasing.created'))->success()->send();
                self::warnAboutSupplierTerms((int) $data['supplier_id'], $lines['quantities']);
            });
    }

    /**
     * @param  array<int, int>  $quantities
     */
    public static function warnAboutSupplierTerms(int $supplierId, array $quantities): void
    {
        $notes = app(SupplierOrderAdvice::class)->for($supplierId, $quantities);

        if ($notes !== []) {
            Notification::make()->title(__('admin_operations.purchase.terms_warning'))->body(implode("\n", $notes))->warning()->persistent()->send();
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrders::route('/'),
            'view' => ViewPurchaseOrder::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getModelLabel(): string
    {
        return __('model_labels.purchase_order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.purchasing.orders');
    }

    /**
     * Who the order goes to and what it holds, read before the e-mail leaves.
     */
    private static function sendSummary(PurchaseOrder $record): string
    {
        $supplier = DB::table('suppliers')->where('id', $record->supplier_id)->first(['name', 'email']);
        $lines = DB::table('purchase_order_items')->where('purchase_order_id', $record->id)->count();

        return implode(' · ', array_filter([
            (string) ($supplier->name ?? ''),
            $supplier === null || blank($supplier->email) ? (string) __('admin_operations.purchase.no_email') : (string) $supplier->email,
            (string) __('small_hints.lines', ['count' => $lines]),
            self::allows('view_costs') ? self::money($record, $record->total_minor) : null,
        ]));
    }

    private static function sendAction(): Action
    {
        return Action::make('send')
            ->label(__('admin.purchasing.send'))
            ->requiresConfirmation()
            ->modalDescription(static fn (PurchaseOrder $record): string => self::sendSummary($record))
            ->visible(static fn (PurchaseOrder $record): bool => $record->status === PurchaseOrderStatus::Draft->value && self::allows('update', $record) && self::allows('view_costs'))
            ->action(static function (PurchaseOrder $record): void {
                $actor = Auth::user();
                // Sending commits the company's money to a supplier: whoever cannot see the prices does not send (SAT-33, T2-SU-009).
                abort_unless($actor instanceof User && $actor->can('update', $record) && $actor->can('view_costs'), 403);

                try {
                    $recipient = app(PurchaseOrderService::class)->send($record->public_id);
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    return;
                }

                $notification = Notification::make()->title(__('admin.purchasing.sent'))
                    ->body($recipient === null ? __('admin_operations.purchase.no_email') : __('admin_operations.purchase.mailed', ['email' => $recipient]));
                ($recipient === null ? $notification->warning() : $notification->success())->send();
            });
    }

    private static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label(__('purchase_order_actions.cancel'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription(__('purchase_order_actions.cancel_description'))
            ->visible(static fn (PurchaseOrder $record): bool => in_array($record->status, [PurchaseOrderStatus::Draft->value, PurchaseOrderStatus::Sent->value], true) && self::allows('create', PurchaseOrder::class))
            ->action(static function (PurchaseOrder $record): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('create', PurchaseOrder::class), 403);

                $done = app(PurchaseOrderService::class)->cancel($record->public_id);
                $notification = Notification::make()->title(__('purchase_order_actions.'.($done ? 'cancelled' : 'not_cancellable')));
                ($done ? $notification->success() : $notification->warning())->send();
            });
    }

    /**
     * The order steps, shared by the list rows and the detail page.
     *
     * @return list<Action>
     */
    public static function stepActions(): array
    {
        return [EditDraftAction::make(), self::sendAction(), self::receiveAction(), self::cancelAction(), CancelRemainingAction::make(), ReverseReceiptAction::make(), PurchaseOrderPdfAction::make()];
    }

    private static function receiveAction(): Action
    {
        return Action::make('receive')
            ->label(__('admin.purchasing.receive'))
            ->visible(static fn (PurchaseOrder $record): bool => in_array($record->status, [PurchaseOrderStatus::Sent->value, PurchaseOrderStatus::PartiallyReceived->value], true) && self::allows('update', $record))
            ->fillForm(static fn (PurchaseOrder $record): array => ['receipt_key' => self::RECEIPT_KEY_PREFIX.Str::ulid(), 'lines' => PurchaseOrderItem::query()->where('purchase_order_id', $record->id)->whereRaw('received_qty + cancelled_qty < ordered_qty')->get()->map(static fn (PurchaseOrderItem $item): array => ['item_id' => $item->id, 'quantity' => $item->ordered_qty - $item->received_qty - $item->cancelled_qty, 'lot_code' => null])->all()])
            ->schema([
                Hidden::make('receipt_key')->required()->rule('regex:/^'.self::RECEIPT_KEY_PREFIX.'[0-9A-Za-z]{26}$/'),
                ...ReceiptDetailFields::header(),
                Repeater::make('lines')->label(__('admin.purchasing.lines'))->minItems(1)->maxItems(config()->integer('panel_limits.purchase_orders.max_lines'))->maxItemsForProcessing(config()->integer('panel_limits.purchase_orders.max_lines'))->addable(false)->deletable(true)->reorderable(false)->schema([
                    Hidden::make('item_id'),
                    TextEntry::make('material_line')->label(__('admin_operations.receipt.material_line'))->columnSpanFull()->state(static fn (Get $get): string => app(PurchaseLineSummary::class)->of((int) $get('item_id'))),
                    QuantityInput::base(TextInput::make('quantity')->label(__('admin_operations.receipt.accepted_quantity'))->helperText(__('admin_operations.receipt.accepted_quantity_hint'))->required()->integer()->minValue(1)->maxValue(config()->integer('inventory.max_quantity')), static fn (Get $get): ?MaterialUnit => self::unitOfItem($get('item_id'))),
                    ReceiptDetailFields::lotCode(static fn (Get $get): ?int => is_numeric($get('item_id')) ? (int) DB::table('purchase_order_items')->where('id', (int) $get('item_id'))->value('material_id') : null),
                    ...ReceiptDetailFields::rejection(),
                ])->columns(3),
            ])
            ->action(static function (Action $action, PurchaseOrder $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('update', $record), 403);

                $lines = [];

                foreach ($data['lines'] as $line) {
                    $item = PurchaseOrderItem::query()->where('id', (int) $line['item_id'])->where('purchase_order_id', $record->id)->firstOrFail();
                    $lines[] = ['material_id' => $item->material_id, 'quantity' => (int) $line['quantity'], 'purchase_order_item_id' => $item->id, 'lot_code' => ($line['lot_code'] ?? null) ?: null,
                        'rejected_quantity' => (int) ($line['rejected_quantity'] ?? 0), 'rejected_reason' => (string) ($line['rejected_reason'] ?? '')];
                }

                try {
                    app(GoodsReceiptService::class)->receive($record->supplier_id, (string) $data['receipt_key'], $lines, $actor->can('approve_over_receipt'), false, $actor->id, ReceiptDetailFields::details($data, $lines));
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    $action->halt();
                }

                app(StockAlertService::class)->evaluate();

                Notification::make()->title(__('admin.purchasing.received_done'))->success()->send();
            });
    }

    private static function allows(string $ability, mixed $arguments = []): bool
    {
        return (bool) Auth::user()?->can($ability, $arguments);
    }

    private static function money(PurchaseOrder $order, int $minor): string
    {
        return app(MoneyFormatter::class)->format(Money::ofMinor($minor, $order->currency_code, $order->currency_exponent), app()->getLocale());
    }
}
