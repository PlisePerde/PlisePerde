<?php

declare(strict_types=1);

namespace App\Filament\Resources\PurchaseOrders\Actions;

use App\Enums\MaterialUnit;
use App\Exceptions\Purchasing\PurchasingException;
use App\Filament\Resources\PurchaseOrders\Schemas\ReceiptDetailFields;
use App\Filament\Schemas\QuantityInput;
use App\Filament\Support\CatalogOptions;
use App\Filament\Support\MissingPrerequisite;
use App\Models\User;
use App\Services\Inventory\StockAlertService;
use App\Services\Purchasing\GoodsReceiptService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The emergency receipt without a purchase order (SAT-14): needs receive_without_po and a written reason.
 */
final class ReceiveWithoutOrderAction
{
    private const string KEY_PREFIX = 'ui:';

    public static function make(): Action
    {
        $action = Action::make('receiveWithoutOrder')
            ->label(__('admin_operations.receipt.without_order'))
            ->color('gray')
            ->visible(static fn (): bool => (bool) Auth::user()?->can('receive_without_po'))
            ->fillForm(static fn (): array => ['receipt_key' => self::KEY_PREFIX.Str::ulid()]);

        return MissingPrerequisite::guard($action, [[MissingPrerequisite::hasSupplier(...), MissingPrerequisite::supplier()], [MissingPrerequisite::hasMaterial(...), MissingPrerequisite::material()]], [
            Hidden::make('receipt_key')->required()->rule('regex:/^'.self::KEY_PREFIX.'[0-9A-Za-z]{26}$/'),
            Select::make('supplier_id')->label(__('admin.purchasing.supplier'))->required()->options(static fn (): array => DB::table('suppliers')->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all()),
            ...ReceiptDetailFields::header(),
            Repeater::make('lines')->label(__('admin.purchasing.lines'))->required()->minItems(1)->maxItems(config()->integer('panel_limits.purchase_orders.max_lines'))->maxItemsForProcessing(config()->integer('panel_limits.purchase_orders.max_lines'))->columns(3)->schema([
                Select::make('material_id')->label(__('admin.materials.code'))->required()->live()->searchable()->options(static fn (): array => CatalogOptions::materials(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::materials($search))->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::materialLabel($value)),
                QuantityInput::base(TextInput::make('quantity')->label(__('admin_operations.receipt.accepted_quantity'))->helperText(__('admin_operations.receipt.accepted_quantity_hint'))->required()->integer()->minValue(1)->maxValue(config()->integer('inventory.max_quantity')), static fn (Get $get): ?MaterialUnit => QuantityInput::ofMaterial($get('material_id'))),
                ReceiptDetailFields::lotCode(static fn (Get $get): ?int => is_numeric($get('material_id')) ? (int) $get('material_id') : null),
                ...ReceiptDetailFields::rejection(),
            ]),
        ])
            ->action(static function (Action $action, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('receive_without_po'), 403);

                $lines = array_values(array_map(static fn (array $line): array => [
                    'material_id' => (int) $line['material_id'], 'quantity' => (int) $line['quantity'], 'purchase_order_item_id' => null, 'lot_code' => ($line['lot_code'] ?? null) ?: null,
                    'rejected_quantity' => (int) ($line['rejected_quantity'] ?? 0), 'rejected_reason' => (string) ($line['rejected_reason'] ?? ''),
                ], (array) $data['lines']));

                try {
                    app(GoodsReceiptService::class)->receive((int) $data['supplier_id'], (string) $data['receipt_key'], $lines, false, true, $actor->id, ReceiptDetailFields::details($data, $lines));
                } catch (PurchasingException $exception) {
                    Notification::make()->title($exception->userMessage())->danger()->send();

                    $action->halt();
                }

                app(StockAlertService::class)->evaluate();

                Notification::make()->title(__('admin.purchasing.received_done'))->success()->send();
            });
    }
}
