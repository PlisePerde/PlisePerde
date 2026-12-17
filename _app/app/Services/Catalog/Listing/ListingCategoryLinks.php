<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Cache\RequestMemo;
use App\Services\Routing\ContentUrl;

/**
 * The "Categories" filter group (LST-21, spec 096): every published category of the store as a link, with the number of products
 * its own listing shows. The count comes from the category's listing snapshot, so it is the number that category page shows.
 * Root categories come in their order, each followed by its children; a category with nothing listed is left out unless the
 * visitor is on it.
 */
final readonly class ListingCategoryLinks
{
    public function __construct(private ListingCatalog $catalog, private ContentUrl $urls, private RequestMemo $memo) {}

    /**
     * @return list<array{id: int, name: string, url: string, count: int, current: bool, depth: int}>
     */
    public function for(Category $current, string $locale): array
    {
        return $this->memo->remember('listing-category-links:'.$current->id.':'.$locale, fn (): array => $this->build($current, $locale));
    }

    /**
     * @return list<array{id: int, name: string, url: string, count: int, current: bool, depth: int}>
     */
    private function build(Category $current, string $locale): array
    {
        $categories = Category::query()->withTranslationIn($locale)->where('status', PublicationStatus::Published)->orderBy('sort_order')->orderBy('id')->get();
        $slugs = Slug::query()->whereIn('category_id', $categories->modelKeys())->where('locale', $locale)->pluck('slug', 'category_id');
        $children = $categories->groupBy(static fn (Category $category): int => (int) $category->parent_id);
        $links = [];

        $walk = function (int $parentId, int $depth) use (&$walk, &$links, $children, $slugs, $current, $locale): void {
            foreach ($children->get($parentId, []) as $category) {
                $slug = $slugs->get($category->id);
                $isCurrent = $category->id === $current->id;

                if (is_string($slug) && $category->hasTranslation($locale)) {
                    $count = count($this->catalog->snapshot($category, $locale)->items);

                    if ($count > 0 || $isCurrent) {
                        $links[] = ['id' => $category->id, 'name' => (string) $category->translated('name', $locale), 'url' => $this->urls->path($slug, $locale), 'count' => $count, 'current' => $isCurrent, 'depth' => $depth];
                    }
                }

                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $links;
    }
}
