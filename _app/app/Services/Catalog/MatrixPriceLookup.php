<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\PriceMatrix;
use App\Models\PriceMatrixCell;
use App\Services\Pricing\PricingReads;
use Illuminate\Support\Collection;
use stdClass;

/**
 * Each axis rounds up to the first step that is equal or larger; a size below the first step takes the first step's
 * price (SCT-08, FYT-18). A size above the largest step has no price.
 */
final readonly class MatrixPriceLookup
{
    public function __construct(private PricingReads $reads) {}

    /**
     * @return int|null TRY minor units; null when no cell covers the size
     */
    public function amountMinor(PriceMatrix $matrix, int $widthMm, int $heightMm): ?int
    {
        $loaded = $this->reads->loadedMatrixCells($matrix->id);

        if ($loaded instanceof Collection) {
            return $this->fromLoaded($loaded, $widthMm, $heightMm);
        }

        $width = PriceMatrixCell::query()->where('price_matrix_id', $matrix->id)->where('width_max_mm', '>=', $widthMm)->min('width_max_mm');
        $height = PriceMatrixCell::query()->where('price_matrix_id', $matrix->id)->where('height_max_mm', '>=', $heightMm)->min('height_max_mm');

        if ($width === null || $height === null) {
            return null;
        }

        $cell = PriceMatrixCell::query()
            ->where('price_matrix_id', $matrix->id)
            ->where('width_max_mm', $width)
            ->where('height_max_mm', $height)
            ->first();

        return $cell?->amount_minor;
    }

    /**
     * The same rule over cells already in memory.
     *
     * @param  Collection<int, stdClass>  $cells
     */
    private function fromLoaded(Collection $cells, int $widthMm, int $heightMm): ?int
    {
        $width = $cells->where('width_max_mm', '>=', $widthMm)->min('width_max_mm');
        $height = $cells->where('height_max_mm', '>=', $heightMm)->min('height_max_mm');

        if ($width === null || $height === null) {
            return null;
        }

        $cell = $cells->first(static fn (stdClass $cell): bool => (int) $cell->width_max_mm === (int) $width && (int) $cell->height_max_mm === (int) $height);

        return $cell === null ? null : (int) $cell->amount_minor;
    }
}
