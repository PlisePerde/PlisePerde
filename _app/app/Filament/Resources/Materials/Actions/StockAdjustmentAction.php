<?php

declare(strict_types=1);

namespace App\Filament\Resources\Materials\Actions;

use App\Enums\InventoryMovementReason;
use App\Enums\MaterialUnit;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Filament\Resources\Materials\Schemas\StockAdjustmentLotFields;
use App\Filament\Schemas\QuantityInput;
use App\Models\Material;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryLedger;
use App\Services\Inventory\ReservedOrders;
use App\Services\Inventory\StockAlertService;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One reasoned stock movement from the material card (docs/06-panels/blueprints/admin-material.md): a count correction in
 * either direction, the opening stock of a material without movements, salvaged material back or a return to the supplier.
 * Waste is recorded on its production job instead (STK-29).
 */
final class StockAdjustmentAction
{
    /** @var array<string, list<string>> reason => directions it allows */
    private const array DIRECTIONS = [
        'count_adjustment' => ['in', 'out'],
        'opening_balance' => ['in'],
        'salvage_adjustment' => ['in'],
        'supplier_return' => ['out'],
    ];

    public static function make(): Action
    {
        return Action::make('adjustStock')
            ->label(__('admin.materials.adjust'))
            ->visible(static fn (): bool => (bool) Auth::user()?->can('adjust_stock'))
            ->schema([
                Select::make('reason')->label(__('admin_operations.adjust.reason'))->selectablePlaceholder(false)->default(InventoryMovementReason::CountAdjustment->value)->live()
                    ->options(static fn (Material $record): array => self::reasons($record))
                    ->afterStateUpdated(static function (Set $set): void {
                        $set('direction', null);
                        $set('lot', null);
                    }),
                Select::make('direction')->label(__('admin.materials.direction'))->required()
                    ->options(static fn (Get $get): array => self::directions((string) $get('reason')))
                    ->live()->afterStateUpdated(static fn (Set $set): mixed => $set('lot', null)),
                ...StockAdjustmentLotFields::make(),
                QuantityInput::base(TextInput::make('quantity')->label(__('admin.materials.quantity'))->required()->integer()->minValue(1)->maxValue(config()->integer('inventory.max_quantity')), static fn (Material $record): MaterialUnit => $record->unit, (string) __('admin.materials.quantity_hint')),
                Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500),
                // Made when the modal opens, so a double submit repeats the same key and the ledger applies it once (RA-088).
                Hidden::make('request_key')->default(static fn (): string => (string) Str::ulid())->required(),
            ])
            ->action(static function (Action $action, Material $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('adjust_stock'), 403);
                $reason = InventoryMovementReason::from((string) ($data['reason'] ?? InventoryMovementReason::CountAdjustment->value));
                abort_unless(array_key_exists($reason->value, self::reasons($record)) && array_key_exists((string) $data['direction'], self::directions($reason->value)), 422);
                $ledger = app(InventoryLedger::class);
                $key = ($reason === InventoryMovementReason::CountAdjustment ? 'count:' : $reason->value.':').$record->id.':'.$data['request_key'];

                try {
                    if ($data['direction'] === 'in') {
                        $ledger->receive($record, (int) $data['quantity'], $reason, $key, StockAdjustmentLotFields::lotId($data), $actor->id, (string) $data['note'], StockAdjustmentLotFields::newLotCode($data));
                    } else {
                        $ledger->withdraw($record, (int) $data['quantity'], $reason, $key, StockAdjustmentLotFields::lotId($data), $actor->id, (string) $data['note'], StockAdjustmentLotFields::unlottedOnly($data));
                    }
                } catch (InsufficientStockException $exception) {
                    $orders = app(ReservedOrders::class)->summary($record->id);
                    // A count below the reserved quantity names the orders that hold the material (STK-36).
                    Notification::make()->title(__($exception->isLotShortage ? 'admin.materials.lot_not_enough' : 'admin.materials.not_enough'))
                        ->body($orders === '' ? null : (string) __('admin_operations.adjust.reserved_orders', ['orders' => $orders]))->danger()->send();

                    $action->halt();
                }

                app(AuditLogger::class)->record('inventory', 'stock_adjusted', 'Stock adjusted by hand', ['material' => $record->getKey(), 'reason' => $reason->value, 'direction' => (string) $data['direction'], 'quantity' => (int) $data['quantity'], 'note' => (string) $data['note']], $record, $actor);

                // The alert follows the new level at once instead of waiting for the hourly scan (B-014).
                app(StockAlertService::class)->evaluate();

                Notification::make()->title(__('admin.materials.adjusted'))->success()->send();
            });
    }

    /**
     * The opening stock exists only before the first movement.
     *
     * @return array<string, string>
     */
    private static function reasons(Material $material): array
    {
        $reasons = array_keys(self::DIRECTIONS);

        if (DB::table('inventory_movements')->where('material_id', $material->id)->exists()) {
            $reasons = array_values(array_diff($reasons, [InventoryMovementReason::OpeningBalance->value]));
        }

        return array_column(array_map(static fn (string $reason): array => ['value' => $reason, 'label' => (string) __('admin_operations.adjust.reasons.'.$reason)], $reasons), 'label', 'value');
    }

    /**
     * @return array<string, string>
     */
    private static function directions(string $reason): array
    {
        $labels = ['in' => (string) __('admin.materials.direction_in'), 'out' => (string) __('admin.materials.direction_out')];

        // A form sent without a reason is a count correction, the field's own default.
        return array_intersect_key($labels, array_flip(self::DIRECTIONS[$reason === '' ? InventoryMovementReason::CountAdjustment->value : $reason] ?? []));
    }
}
