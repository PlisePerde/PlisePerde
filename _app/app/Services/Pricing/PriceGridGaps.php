<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use Illuminate\Support\Facades\DB;

/**
 * The width and height pairs a price table lacks: every width step needs every height step, or a size inside the table has no
 * price. Activation and the publication conditions judge a table by this one rule.
 */
final class PriceGridGaps
{
    /**
     * @return list<array{width: int, height: int}>
     */
    public function of(int $matrixId): array
    {
        $cells = DB::table('price_matrix_cells')->where('price_matrix_id', $matrixId)->get(['width_max_mm', 'height_max_mm']);
        $present = [];

        foreach ($cells as $cell) {
            $present[(int) $cell->width_max_mm][(int) $cell->height_max_mm] = true;
        }

        $heights = $cells->pluck('height_max_mm')->map(intval(...))->unique()->sort()->values()->all();
        ksort($present);
        $gaps = [];

        foreach ($present as $width => $row) {
            foreach ($heights as $height) {
                if (! isset($row[$height])) {
                    $gaps[] = ['width' => $width, 'height' => $height];
                }
            }
        }

        return $gaps;
    }
}
