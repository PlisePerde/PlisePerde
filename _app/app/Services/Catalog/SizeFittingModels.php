<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\Slug;
use App\Services\Catalog\Listing\ListingParams;
use App\Services\Routing\ContentUrl;
use App\ValueObjects\Dimensions;

/**
 * Where to look for a model that can be made in a size this one cannot: the product's own category, filtered by that size
 * (W-10).
 */
final readonly class SizeFittingModels
{
    public function __construct(private PrimaryCategory $primaryCategory, private ContentUrl $urls, private ListingParams $names) {}

    public function url(Product $product, int $widthMm, int $heightMm, string $locale): ?string
    {
        $categoryId = $this->primaryCategory->idOf($product);
        $slug = $categoryId === null ? '' : Slug::valueOf('category_id', $categoryId, $locale);

        return $slug === '' ? null : $this->urls->path($slug, $locale).'?'.http_build_query([
            $this->names->name('width', $locale) => intdiv($widthMm, Dimensions::MM_PER_CM),
            $this->names->name('height', $locale) => intdiv($heightMm, Dimensions::MM_PER_CM),
        ]);
    }
}
