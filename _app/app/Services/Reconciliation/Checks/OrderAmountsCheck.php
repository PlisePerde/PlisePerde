<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\AlertsStaff;
use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Services\Orders\OrderTotalsReconciler;
use Illuminate\Support\Facades\DB;

/**
 * The order header agrees with its lines and shipping VAT lines (part of what `orders:reconcile` and `inventory:reconcile`
 * print; the line tax components are TaxComponentsCheck). The header equation itself is a database CHECK (ck_orders_total).
 * The money held for an order belongs to the payment report (`payments:reconcile-daily`).
 */
final readonly class OrderAmountsCheck implements AlertsStaff, ReconciliationCheck
{
    public const string KEY = 'order_amounts';

    public function __construct(private OrderTotalsReconciler $reconciler) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function staffPermission(): string
    {
        return 'process_refund';
    }

    public function staffMessageKey(): string
    {
        return 'admin_operations.reconciliation.money';
    }

    public function differences(): array
    {
        $findings = $this->reconciler->headerFindings();
        $publicIds = DB::table('orders')->whereIn('id', array_column($findings, 'order_id'))->pluck('public_id', 'id');

        return array_map(static fn (array $row): Difference => new Difference('order:'.$publicIds->get($row['order_id']), $row['check'], $row['expected'], $row['actual']), $findings);
    }
}
