<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * An order whose cash on delivery parcel was refused is never recorded as delivered.
 */
final class CodRefusalCheck implements ReconciliationCheck
{
    public const string KEY = 'cod_refusal';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $rows = DB::table('cash_on_delivery_refusals as r')->join('orders as o', 'o.id', '=', 'r.order_id')
            ->whereIn('o.status', [OrderStatus::Delivered->value, OrderStatus::Completed->value])->orderBy('r.id')->pluck('o.public_id');

        return array_values($rows->map(static fn (mixed $publicId): Difference => new Difference('order:'.$publicId, 'refused_but_delivered'))->all());
    }
}
