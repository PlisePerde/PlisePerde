<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockMovements\Actions;

use App\Enums\InventoryMovementReason;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Inventory\InventoryOperationException;
use App\Models\InventoryMovement;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\InventoryLedger;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Corrects a wrong hand-entered movement with its linked opposite (STK-11). Receipts are reversed from their purchase
 * order and production waste, issues, reservations and returns are not offered here, so their own records stay in step.
 */
final class ReverseMovementAction
{
    private const array REVERSIBLE = [InventoryMovementReason::OpeningBalance, InventoryMovementReason::CountAdjustment, InventoryMovementReason::SalvageAdjustment, InventoryMovementReason::SupplierReturn, InventoryMovementReason::ProductionWaste];

    public static function make(): Action
    {
        return Action::make('reverse')
            ->label(__('admin_operations.reverse.action'))
            ->color('danger')
            ->modalDescription(__('admin_operations.reverse.hint'))
            ->visible(static fn (InventoryMovement $record): bool => (bool) Auth::user()?->can('adjust_stock') && self::isOpen($record))
            ->schema([Textarea::make('note')->label(__('admin.orders.note'))->required()->maxLength(500)])
            ->action(static function (InventoryMovement $record, array $data): void {
                $actor = Auth::user();
                abort_unless($actor instanceof User && $actor->can('adjust_stock') && self::isOpen($record), 403);

                try {
                    app(InventoryLedger::class)->reverse((int) $record->getKey(), 'reverse:'.$record->getKey(), $actor->id, (string) $data['note']);
                } catch (InsufficientStockException $exception) {
                    Notification::make()->title($exception->isLotShortage ? __('admin_operations.reverse.failed_lot') : __('admin_operations.reverse.failed_stock'))->danger()->send();

                    return;
                } catch (InventoryOperationException) {
                    Notification::make()->title(__('admin_operations.reverse.failed'))->danger()->send();

                    return;
                }

                app(AuditLogger::class)->record('inventory', 'movement_reversed', 'Stock movement reversed', ['movement' => $record->getKey(), 'note' => (string) $data['note']]);
                Notification::make()->title(__('admin_operations.reverse.done'))->success()->send();
            });
    }

    private static function isOpen(InventoryMovement $record): bool
    {
        $reason = $record->getAttribute('reason');
        $reason = $reason instanceof InventoryMovementReason ? $reason : InventoryMovementReason::tryFrom((string) $reason);

        return in_array($reason, self::REVERSIBLE, true) && $record->getAttribute('reverses_movement_id') === null
            && ! DB::table('inventory_movements')->where('reverses_movement_id', $record->getKey())->exists();
    }
}
