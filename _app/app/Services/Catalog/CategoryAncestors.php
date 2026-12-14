<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Slug;
use App\Services\Routing\ContentUrl;

/**
 * The breadcrumb parents of a category page.
 */
final readonly class CategoryAncestors
{
    public function __construct(private ContentUrl $urls) {}

    /**
     * The published parent categories, root first, for the breadcrumb trail (page-header.md §3).
     *
     * @return list<array{id: int, name: string, url: string}>
     */
    public function of(Category $category, string $locale): array
    {
        $chain = [];
        $seen = [$category->id => true];
        $parent = $category->parent;

        while ($parent instanceof Category && ! isset($seen[$parent->id])) {
            $seen[$parent->id] = true;
            $slug = Slug::query()->where('category_id', $parent->id)->where('locale', $locale)->value('slug');

            if ($parent->status === PublicationStatus::Published && is_string($slug)) {
                array_unshift($chain, ['id' => $parent->id, 'name' => (string) $parent->translated('name', $locale), 'url' => $this->urls->absolute($slug, $locale)]);
            }

            $parent = $parent->parent;
        }

        return $chain;
    }
}
