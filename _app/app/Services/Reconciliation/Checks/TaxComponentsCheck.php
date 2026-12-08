<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\AlertsStaff;
use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Services\Orders\OrderTotalsReconciler;
use Illuminate\Support\Facades\DB;

/**
 * The tax of every order line is the sum of its tax components (contract.md §9, DBS-01 tax component equation); one finding
 * per order. The order header against its lines is OrderAmountsCheck.
 */
final readonly class TaxComponentsCheck implements AlertsStaff, ReconciliationCheck
{
    public const string KEY = 'tax_components';

    private const string DETAIL = 'line_tax_vs_components';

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
        $perOrder = [];

        foreach ($this->reconciler->lineTaxFindings() as $line) {
            $sums = $perOrder[$line['order_id']] ?? [0, 0];
            $perOrder[$line['order_id']] = [$sums[0] + $line['expected'], $sums[1] + $line['actual']];
        }

        $publicIds = DB::table('orders')->whereIn('id', array_keys($perOrder))->pluck('public_id', 'id');
        $differences = [];

        foreach ($perOrder as $orderId => [$components, $lines]) {
            $differences[] = new Difference('order:'.$publicIds->get($orderId), self::DETAIL, $components, $lines);
        }

        return $differences;
    }
}
