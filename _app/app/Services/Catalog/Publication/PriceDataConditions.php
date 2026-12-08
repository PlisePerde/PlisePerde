<?php

declare(strict_types=1);

namespace App\Services\Catalog\Publication;

use App\Data\Catalog\PublicationCandidate;
use App\Data\Catalog\PublicationFailure;
use App\Enums\PriceMatrixStatus;
use App\Enums\PricingStrategy;
use App\Enums\VariantStatus;
use App\Models\PriceMatrix;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/**
 * Conditions 2 and 5: the price data is complete and the size limits stay inside the price table (catalog.md §2.2).
 */
final class PriceDataConditions
{
    /**
     * @return list<PublicationFailure>
     */
    public function failures(PublicationCandidate $candidate): array
    {
        $product = $candidate->product;

        if (! in_array($product->pricing_strategy, $product->type->allowedPricingStrategies($product->is_fixed_price_exception), true)) {
            return [new PublicationFailure(2, 'strategy_invalid')];
        }

        $prices = $product->exists
            ? ProductVariant::query()->where('product_id', $product->id)->where('status', VariantStatus::Active)->pluck('base_price_minor')->all()
            : [];

        if ($prices === []) {
            return [new PublicationFailure(2, 'no_active_variant')];
        }

        return match ($product->pricing_strategy) {
            PricingStrategy::Area => min($prices) > 0 ? [] : [new PublicationFailure(2, 'square_metre_price')],
            PricingStrategy::Fixed => min($prices) >= 0 ? [] : [new PublicationFailure(2, 'fixed_price')],
            PricingStrategy::Matrix => $this->matrixFailures($candidate),
        };
    }

    /**
     * @return list<PublicationFailure>
     */
    private function matrixFailures(PublicationCandidate $candidate): array
    {
        $product = $candidate->product;

        if ($product->default_price_matrix_id === null) {
            return [new PublicationFailure(2, 'no_price_table')];
        }

        $ids = ProductOption::query()->where('product_id', $product->id)->where('is_active', true)->whereNotNull('price_matrix_id')
            ->pluck('price_matrix_id')->push($product->default_price_matrix_id)->unique()->all();
        $matrices = PriceMatrix::query()->whereIn('id', $ids)->orderBy('id')->get();
        // A reference to a table that is gone (possible where the database cannot hold the key) is not a usable table.
        $failures = $matrices->count() === count($ids) ? [] : [new PublicationFailure(2, 'no_price_table')];

        foreach ($matrices as $matrix) {
            if ($matrix->status !== PriceMatrixStatus::Active) {
                $failures[] = new PublicationFailure(2, 'price_table_inactive', ['table' => $matrix->name]);

                continue;
            }

            $bounds = DB::table('price_matrix_cells')->where('price_matrix_id', $matrix->id)
                ->selectRaw('count(*) as cells, count(distinct width_max_mm) as widths, count(distinct height_max_mm) as heights, max(width_max_mm) as width, max(height_max_mm) as height')
                ->first();

            if ($bounds === null || (int) $bounds->cells === 0 || (int) $bounds->cells !== (int) $bounds->widths * (int) $bounds->heights) {
                $failures[] = new PublicationFailure(2, 'price_table_gaps', ['table' => $matrix->name]);

                continue;
            }

            if ((int) $product->max_width_mm > (int) $bounds->width || (int) $product->max_height_mm > (int) $bounds->height) {
                $failures[] = new PublicationFailure(5, 'limits_exceed_table', ['table' => $matrix->name, 'width' => (int) $bounds->width, 'height' => (int) $bounds->height]);
            }
        }

        return $failures;
    }
}
