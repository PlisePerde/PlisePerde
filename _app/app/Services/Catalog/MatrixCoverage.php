<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Services\Pricing\BillableSizeResolver;
use Illuminate\Support\Facades\DB;

/**
 * Whether price tables reach the largest size a product may be ordered in (FYT-19, SCT-08): the biggest width and height step of
 * each table must cover the product's maximum, rounded up the way a size is priced (FYT-17). A product without a maximum on an
 * axis is not judged on that axis.
 */
final readonly class MatrixCoverage
{
    public function __construct(private BillableSizeResolver $sizes) {}

    /**
     * @param  list<int>  $matrixIds
     */
    public function covers(array $matrixIds, ?int $maxWidthMm, ?int $maxHeightMm): bool
    {
        foreach ($matrixIds as $matrixId) {
            $largest = DB::table('price_matrix_cells')->where('price_matrix_id', $matrixId)->selectRaw('MAX(width_max_mm) as width, MAX(height_max_mm) as height')->first();

            if (($maxWidthMm !== null && (int) ($largest->width ?? 0) < $this->sizes->roundUp($maxWidthMm))
                || ($maxHeightMm !== null && (int) ($largest->height ?? 0) < $this->sizes->roundUp($maxHeightMm))) {
                return false;
            }
        }

        return true;
    }

    /**
     * The tables a product prices from: its own and those of its option values.
     *
     * @return list<int>
     */
    public function tablesOf(int $productId, ?int $defaultMatrixId): array
    {
        $ids = DB::table('product_options')->where('product_id', $productId)->whereNotNull('price_matrix_id')->pluck('price_matrix_id')->all();

        return array_values(array_unique(array_map(intval(...), array_filter([$defaultMatrixId, ...$ids]))));
    }
}
