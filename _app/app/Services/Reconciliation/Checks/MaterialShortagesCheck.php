<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Enums\OrderStatus;
use Illuminate\Support\Facades\DB;

/**
 * An open material shortage of a cancelled order waits for nothing.
 */
final class MaterialShortagesCheck implements ReconciliationCheck
{
    public const string KEY = 'material_shortages';

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $rows = DB::table('material_shortages as s')->join('orders as o', 'o.id', '=', 's.order_id')
            ->where('s.status', 'open')->where('o.status', OrderStatus::Cancelled->value)->orderBy('s.id')->get(['s.id', 's.quantity']);

        return array_values($rows->map(static fn (object $row): Difference => new Difference('material_shortage:'.$row->id, 'open_for_cancelled_order', 0, (int) $row->quantity))->all());
    }
}
