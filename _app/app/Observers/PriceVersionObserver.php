<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Option;
use App\Models\PriceMatrix;
use App\Models\PriceMatrixCell;
use App\Models\Product;
use App\Models\ProductDimensionLimit;
use App\Models\ProductOption;
use App\Models\ProductVariant;
use App\Models\VariantPrice;
use App\Services\Catalog\PriceVersionBatch;
use Illuminate\Database\Eloquent\Model;

/**
 * Raises products.price_version whenever a price-affecting row changes (SCT-03). Runs inside the caller's
 * transaction, so the version and the change commit together.
 */
final readonly class PriceVersionObserver
{
    private const array PRODUCT_COLUMNS = ['min_billable_area_mm2', 'min_width_mm', 'max_width_mm', 'min_height_mm', 'max_height_mm', 'pricing_strategy', 'default_price_matrix_id', 'tax_class_id'];

    private const array OPTION_COLUMNS = ['price_adjustment_kind', 'price_adjustment_minor', 'price_adjustment_bp'];

    public function __construct(private PriceVersionBatch $batch) {}

    public function created(Model $model): void
    {
        $this->bumpFor($model);
    }

    public function updated(Model $model): void
    {
        if ($this->touchesPrice($model)) {
            $this->bumpFor($model);
        }
    }

    public function deleted(Model $model): void
    {
        $this->bumpFor($model);
    }

    private function touchesPrice(Model $model): bool
    {
        return match (true) {
            $model instanceof Product => $model->wasChanged(self::PRODUCT_COLUMNS),
            $model instanceof ProductVariant => $model->wasChanged('base_price_minor'),
            $model instanceof Option => $model->wasChanged(self::OPTION_COLUMNS),
            $model instanceof ProductOption => $model->wasChanged(['price_adjustment_override_minor', 'price_matrix_id', 'is_active']),
            default => true,
        };
    }

    private function bumpFor(Model $model): void
    {
        // A cell or price whose matrix or variant is already gone resolves to product 0: nothing to bump.
        $this->batch->touch($this->productIds($model));
    }

    /**
     * @return array<int, int>
     */
    private function productIds(Model $model): array
    {
        return match (true) {
            $model instanceof Product => [$model->id],
            $model instanceof ProductVariant, $model instanceof ProductOption, $model instanceof ProductDimensionLimit, $model instanceof PriceMatrix => [$model->product_id],
            $model instanceof PriceMatrixCell => [(int) PriceMatrix::query()->whereKey($model->price_matrix_id)->value('product_id')],
            $model instanceof VariantPrice => [(int) ProductVariant::query()->whereKey($model->variant_id)->value('product_id')],
            $model instanceof Option => ProductOption::query()->where('option_id', $model->id)->pluck('product_id')->map(static fn (mixed $id): int => (int) $id)->unique()->values()->all(),
            default => [],
        };
    }
}
