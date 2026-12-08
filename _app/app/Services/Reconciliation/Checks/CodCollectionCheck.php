<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A cash on delivery parcel that was handed over, but whose money is still not recorded after the allowed days: the order may
 * have completed on its own, so only this report and the collection tab keep the money in sight (ODM-39).
 */
final class CodCollectionCheck implements ReconciliationCheck
{
    public const string KEY = 'cod_collection';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $limit = now()->subDays(config()->integer('reconciliation.cod_collection_days'));

        $rows = DB::table('orders as o')
            ->where('o.payment_method', PaymentMethod::CashOnDelivery->value)
            ->whereIn('o.status', [OrderStatus::Delivered->value, OrderStatus::Completed->value])
            ->whereNotExists(static fn (Builder $paid) => $paid->from('payment_attempts as a')->whereColumn('a.order_id', 'o.id')->where('a.provider', 'cash_on_delivery')->where('a.status', 'succeeded'))
            ->whereNotExists(static fn (Builder $refused) => $refused->from('cash_on_delivery_refusals as r')->whereColumn('r.order_id', 'o.id'))
            ->whereExists(static fn (Builder $delivered) => $delivered->from('order_status_history as h')->whereColumn('h.order_id', 'o.id')->where('h.to_status', OrderStatus::Delivered->value)->where('h.occurred_at', '<=', $limit))
            ->orderBy('o.id')
            ->get(['o.public_id', 'o.total_minor']);

        return array_values($rows->map(static fn (object $row): Difference => new Difference('order:'.$row->public_id, 'cod_not_collected', (int) $row->total_minor, 0))->all());
    }
}
