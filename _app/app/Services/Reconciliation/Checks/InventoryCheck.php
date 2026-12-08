<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\AlertsStaff;
use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Services\Inventory\StockReconciler;

/**
 * Stock ledger against levels, lots and open reservations (the same comparison `inventory:reconcile` prints).
 */
final readonly class InventoryCheck implements AlertsStaff, ReconciliationCheck
{
    public const string KEY = 'inventory_ledger';

    public function __construct(private StockReconciler $reconciler) {}

    public function key(): string
    {
        return self::KEY;
    }

    /** A stock difference is fixed with a reasoned count adjustment, so its holders are told (STK-12). */
    public function staffPermission(): string
    {
        return 'adjust_stock';
    }

    public function staffMessageKey(): string
    {
        return 'admin_operations.reconciliation.stock';
    }

    public function differences(): array
    {
        return array_map(static fn (array $row): Difference => new Difference('material:'.$row['material_id'], $row['check'], $row['expected'], $row['actual']), $this->reconciler->findings());
    }
}
