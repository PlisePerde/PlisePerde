<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Enums\ProductType;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

/**
 * The made-to-measure lines of an appointment's order that the installation team measures on site. Only titles and
 * the customer's own sizes are read, never an amount (HZM-37).
 */
final class MeasuredLines
{
    /**
     * @return list<object{id: int, product_title_snapshot: string, width_mm: int|null, height_mm: int|null}>
     */
    public function for(Appointment $appointment): array
    {
        /** @var list<object{id: int, product_title_snapshot: string, width_mm: int|null, height_mm: int|null}> $lines */
        $lines = DB::table('order_items')->where('order_id', $appointment->order_id)->where('item_kind', ProductType::MadeToMeasure->value)
            ->orderBy('line_no')->get(['id', 'product_title_snapshot', 'width_mm', 'height_mm'])->all();

        return $lines;
    }
}
