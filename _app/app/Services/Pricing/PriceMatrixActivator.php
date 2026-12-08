<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceMatrixStatus;
use App\Enums\PricingStrategy;
use App\Enums\PublicationStatus;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Models\PriceMatrix;
use App\Models\Product;
use App\Services\Catalog\MatrixCoverage;
use Illuminate\Support\Facades\DB;

/**
 * Makes a draft price table the one in force (FYT-20): in one transaction the previous active version of the same family becomes
 * archived (never deleted), and every place that pointed at it — the product's default and the options with their own table —
 * points at the new one, which raises the product's price version through the matrix observer.
 */
final readonly class PriceMatrixActivator
{
    public function __construct(private MatrixCoverage $coverage, private PriceGridGaps $grid) {}

    /**
     * @throws PriceMatrixImportException
     */
    public function activate(PriceMatrix $draft): PriceMatrix
    {
        return DB::transaction(function () use ($draft): PriceMatrix {
            // Serialised per product; the draft is judged again under the lock, so a second activation finds it already active and stops.
            DB::table('products')->where('id', $draft->product_id)->lockForUpdate()->first();
            $draft = PriceMatrix::query()->findOrFail($draft->id);

            if ($draft->status !== PriceMatrixStatus::Draft || ! DB::table('price_matrix_cells')->where('price_matrix_id', $draft->id)->exists()) {
                throw new PriceMatrixImportException([['line' => null, 'code' => 'not_a_usable_draft']]);
            }

            $gaps = $this->grid->of($draft->id);

            if ($gaps !== []) {
                throw new PriceMatrixImportException(array_map(static fn (array $gap): array => ['line' => null, 'code' => 'missing_cell', 'values' => $gap], $gaps));
            }

            $product = Product::query()->findOrFail($draft->product_id);

            // FYT-19: a table that replaces the one a live product sells from must reach its largest size.
            if ($product->status !== PublicationStatus::Draft && ! $this->coverage->covers([$draft->id], $product->max_width_mm, $product->max_height_mm)) {
                throw new PriceMatrixImportException([['line' => null, 'code' => 'does_not_cover']]);
            }

            $family = (string) preg_replace('/-v\d+$/', '', $draft->code_key);
            $previous = PriceMatrix::query()->where('product_id', $draft->product_id)->where('status', PriceMatrixStatus::Active)->inFamily($family)->get();

            foreach ($previous as $old) {
                $old->update(['status' => PriceMatrixStatus::Archived]);
                Product::query()->whereKey($draft->product_id)->where('default_price_matrix_id', $old->id)->update(['default_price_matrix_id' => $draft->id]);
                DB::table('product_options')->where('price_matrix_id', $old->id)->update(['price_matrix_id' => $draft->id]);
            }

            // A table in force has nothing left to wait for.
            DB::table('price_matrices')->where('id', $draft->id)->update(['activate_at' => null, 'activation_scheduled_by_user_id' => null]);
            $draft->update(['status' => PriceMatrixStatus::Active]);

            // A matrix product with no default table yet takes the first one that goes into force; a table of another family
            // never replaces an existing default.
            if ($product->pricing_strategy === PricingStrategy::Matrix) {
                Product::query()->whereKey($draft->product_id)->whereNull('default_price_matrix_id')->first()?->update(['default_price_matrix_id' => $draft->id]);
            }

            return $draft;
        });
    }
}
