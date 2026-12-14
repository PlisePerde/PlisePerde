<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Data\Media\ResponsiveImage;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Product;
use App\Services\Routing\ContentUrl;
use App\Services\Store\StoreMenu;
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
     * The categories next to the one the product's breadcrumb names (its parent's children, the root categories for a root one), for the
     * menu of that breadcrumb item.
     *
     * @return list<array{id: int, category: string, label: string, name: string, url: string, active: bool, image: string|null, picture: ResponsiveImage|null}>
     */
    public function neighbours(Product $product, string $locale): array
    {
        $category = $this->shown($product, $locale);

        if ($category === null) {
            return [];
        }

        $menu = app(StoreMenu::class);

        return $category['parent_id'] === null ? $menu->rootsIn($locale, 50) : $menu->childrenOf($category['parent_id'], $locale);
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
     * @return array{name: string, slug: string, id: int, parent_id: int|null}|null
     */
    private function shown(Product $product, string $locale): ?array
    {
        $row = $product->categories()
            ->join('category_translations as shown_text', static fn (JoinClause $join) => $join->on('shown_text.category_id', '=', 'categories.id')->where('shown_text.locale', $locale))
            ->join('slugs as shown_address', static fn (JoinClause $join) => $join->on('shown_address.category_id', '=', 'categories.id')->where('shown_address.locale', $locale))
            ->where('status', PublicationStatus::Published->value)
            ->orderByPivot('is_primary', 'desc')->orderByPivot('sort_order')->orderBy('categories.id')
            ->toBase()->where('shown_text.name', '!=', '')->first(['shown_text.name', 'shown_address.slug', 'categories.id', 'categories.parent_id']);

        return $row === null ? null : ['name' => (string) $row->name, 'slug' => (string) $row->slug, 'id' => (int) $row->id, 'parent_id' => $row->parent_id === null ? null : (int) $row->parent_id];
    }
}
