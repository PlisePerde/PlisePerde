<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PricingStrategy;
use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Production\OptionMaterialCoverage;
use Illuminate\Support\Facades\DB;

/**
 * A product priced by a table leaves draft only once a table is in force (database check `ck_products_matrix`) and every table it
 * prices from reaches its largest size (FYT-19).
 */
final readonly class ProductPublicationRule
{
    public function __construct(private MatrixCoverage $coverage) {}

    public function leavesSizesUnpriced(mixed $status, mixed $strategy, ?Product $product, mixed $maxWidthMm, mixed $maxHeightMm): bool
    {
        if ($this->value($status) === PublicationStatus::Draft->value || $this->value($strategy) !== PricingStrategy::Matrix->value || ! $product instanceof Product) {
            return false;
        }

        $bound = static fn (mixed $value): ?int => is_numeric($value) ? (int) $value : null;

        return ! $this->coverage->covers($this->coverage->tablesOf($product->id, $product->default_price_matrix_id), $bound($maxWidthMm), $bound($maxHeightMm));
    }

    public function lacksPriceTable(mixed $status, mixed $strategy, ?Product $product): bool
    {
        return $this->value($status) !== PublicationStatus::Draft->value
            && $this->value($strategy) === PricingStrategy::Matrix->value
            && $product?->default_price_matrix_id === null;
    }

    /**
     * What still keeps a stock-tracked product from being published: a made-to-measure product needs an active recipe and a
     * material mapping for every choice it takes a material from (URT-01, URT-03); a standard product or sample needs a stock
     * material on every active variant (STK-02).
     *
     * @return 'recipe_required'|'mapping_required'|'variant_material_required'|null
     */
    public function productionGap(mixed $status, mixed $type, bool $tracksStock, ?Product $product): ?string
    {
        if ($this->value($status) !== PublicationStatus::Published->value || ! $tracksStock) {
            return null;
        }

        $type = $type instanceof ProductType ? $type->value : $type;

        if ($type === ProductType::MadeToMeasure->value) {
            if (! $product instanceof Product || ! DB::table('bill_of_materials')->where('product_id', $product->id)->where('status', 'active')->exists()) {
                return 'recipe_required';
            }

            return app(OptionMaterialCoverage::class)->unmappedOptions($product->id) === [] ? null : 'mapping_required';
        }

        if (! in_array($type, [ProductType::Standard->value, ProductType::FabricSample->value], true)) {
            return null;
        }

        return $product instanceof Product && DB::table('product_variants')->where('product_id', $product->id)->where('status', 'active')->whereNull('material_id')->exists() ? 'variant_material_required' : null;
    }

    private function value(mixed $state): mixed
    {
        return $state instanceof PublicationStatus || $state instanceof PricingStrategy ? $state->value : $state;
    }
}
