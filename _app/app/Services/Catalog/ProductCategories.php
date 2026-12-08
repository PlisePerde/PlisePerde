<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Services\Routing\ContentUrl;
use Illuminate\Database\Query\JoinClause;

/**
 * The category a product's breadcrumb and its address after archiving point to (KAT-10): the primary one, and while that one
 * is not on the storefront the next published category of the product (docs/04-database/schema/catalog.md, category archive).
 */
final readonly class ProductCategories
{
    public function __construct(private ContentUrl $urls) {}

    /**
     * @return array{name: string, url: string}|null null when no category of the product is published in this language
     */
    public function trailCategory(Product $product, string $locale): ?array
    {
        $category = $this->shown($product, $locale);

        return $category === null ? null : ['name' => $category['name'], 'url' => $this->urls->absolute($category['slug'], $locale)];
    }

    /**
     * Where an archived product's address goes (KAT-07): the category path, null when there is none and the address is gone.
     */
    public function redirectPath(Product $product, string $locale): ?string
    {
        $category = $this->shown($product, $locale);

        return $category === null ? null : $this->urls->path($category['slug'], $locale);
    }

    /**
     * The primary category when it is not published: the editor is warned that the breadcrumb falls back to another one.
     */
    public function unavailablePrimary(Product $product): ?Category
    {
        $primary = $product->categories()->wherePivot('is_primary', true)->first();

        return $primary instanceof Category && $primary->status !== PublicationStatus::Published ? $primary : null;
    }

    /**
     * One query: the first published category, the primary one before the others, that has a name and an address in this language.
     *
     * @return array{name: string, slug: string}|null
     */
    private function shown(Product $product, string $locale): ?array
    {
        $row = $product->categories()
            ->join('category_translations as shown_text', static fn (JoinClause $join) => $join->on('shown_text.category_id', '=', 'categories.id')->where('shown_text.locale', $locale))
            ->join('slugs as shown_address', static fn (JoinClause $join) => $join->on('shown_address.category_id', '=', 'categories.id')->where('shown_address.locale', $locale))
            ->where('status', PublicationStatus::Published->value)
            ->orderByPivot('is_primary', 'desc')->orderByPivot('sort_order')->orderBy('categories.id')
            ->toBase()->where('shown_text.name', '!=', '')->first(['shown_text.name', 'shown_address.slug']);

        return $row === null ? null : ['name' => (string) $row->name, 'slug' => (string) $row->slug];
    }
}
