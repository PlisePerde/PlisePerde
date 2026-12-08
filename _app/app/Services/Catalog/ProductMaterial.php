<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Option;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Cache\RequestMemo;
use App\Services\Content\RichText;

/**
 * What a product is made of, as somebody wrote it: the product's own text of the language, else the composition of the fabric
 * of the variant. Nothing is derived from a name (ADR-0753).
 */
final readonly class ProductMaterial
{
    public function __construct(private DefaultVariant $variants, private RequestMemo $memo) {}

    public function for(Product $product, string $locale, ?ProductVariant $variant = null): ?string
    {
        $own = trim((string) $product->translated('material', $locale));

        if ($own !== '') {
            return $own;
        }

        $variant ??= $this->variants->of($product->id);

        if (! $variant instanceof ProductVariant || $variant->fabric_option_id === null) {
            return null;
        }

        $fabricId = $variant->fabric_option_id;

        return $this->memo->remember('fabric-composition:'.$fabricId.':'.$locale, static function () use ($fabricId, $locale): ?string {
            $fabric = Option::query()->with('translations')->find($fabricId);
            $composition = trim(RichText::plain((string) $fabric?->translated('composition', $locale)));

            return $composition === '' ? null : $composition;
        });
    }
}
