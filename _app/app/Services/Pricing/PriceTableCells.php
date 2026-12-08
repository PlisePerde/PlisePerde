<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Models\PriceMatrix;
use App\Services\Localization\MinorUnits;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * The cells of a stored price table written back as the text the importer reads, so a version can be copied or taken out and
 * brought in again without typing it (pricing-engine.md §3). Amounts go from minor units to text without a float.
 */
final class PriceTableCells
{
    private const string BOM = "\u{FEFF}";

    /**
     * One `width;height;amount` line per cell, steps going up.
     */
    public function listText(PriceMatrix $matrix): string
    {
        return $this->cells($matrix)->map(fn (stdClass $cell): string => $cell->width_max_mm.';'.$cell->height_max_mm.';'.$this->amount((int) $cell->amount_minor))->implode("\n");
    }

    /**
     * The same table as the grid of the template: widths in the first row, heights in the first column.
     */
    public function csv(PriceMatrix $matrix): string
    {
        $cells = $this->cells($matrix);
        $widths = $cells->pluck('width_max_mm')->unique()->sort()->values();
        $lines = [implode(';', ['boy\\en', ...$widths->all()])];

        foreach ($cells->groupBy('height_max_mm')->sortKeys() as $height => $row) {
            $amounts = $row->keyBy('width_max_mm');
            $lines[] = implode(';', [$height, ...$widths->map(fn (int|string $width): string => isset($amounts[$width]) ? $this->amount((int) $amounts[$width]->amount_minor) : '')->all()]);
        }

        return self::BOM.implode("\r\n", $lines)."\r\n";
    }

    /**
     * @return Collection<int, stdClass>
     */
    private function cells(PriceMatrix $matrix): Collection
    {
        return DB::table('price_matrix_cells')->where('price_matrix_id', $matrix->id)->orderBy('height_max_mm')->orderBy('width_max_mm')->get(['width_max_mm', 'height_max_mm', 'amount_minor']);
    }

    private function amount(int $minor): string
    {
        return MinorUnits::format($minor);
    }
}
