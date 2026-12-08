<?php

declare(strict_types=1);

namespace App\Services\Seo\Schema;

use App\Data\Catalog\ColourFamilyGroup;
use App\Models\Product;
use App\Services\Catalog\Colours\ColourSeriesFamilies;

/**
 * The `ProductGroup` of a colour series as Google describes it for variants on pages of their own (ADR-0753): every page of
 * the family carries the same group, describes its own product in full and names the others by their address only.
 */
final readonly class ProductGroupNode
{
    private const string VARIES_BY = 'https://schema.org/color';

    public function __construct(private SchemaContext $context, private ColourSeriesFamilies $families) {}

    /**
     * @param  string  $productId  the `@id` of the product node of this page
     * @return array<string, mixed>|null null when the product is not one of a family in the language
     */
    public function toArray(Product $product, string $productId, string $locale): ?array
    {
        $family = $this->families->of($product, $locale);

        if (! $family instanceof ColourFamilyGroup) {
            return null;
        }

        $variants = [];

        foreach ($family->members as $id => $member) {
            $variants[] = $id === $product->id ? ['@id' => $productId] : ['@type' => 'Product', 'url' => $member['url']];
        }

        return array_filter([
            '@type' => 'ProductGroup',
            '@id' => $this->context->site().'/#product-group-'.$family->publicId,
            'productGroupID' => $family->publicId,
            'name' => $family->name,
            'description' => $family->description,
            'variesBy' => [self::VARIES_BY],
            'hasVariant' => $variants,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
