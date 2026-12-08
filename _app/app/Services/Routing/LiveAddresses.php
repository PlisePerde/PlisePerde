<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\Locales;

/**
 * Whether a path is the address of content a visitor can open today. A redirect from such a path would never be followed.
 */
final readonly class LiveAddresses
{
    public function __construct(private Locales $locales) {}

    public function isContent(string $path): bool
    {
        if (preg_match('#^/(?:([a-z]{2})/)?([a-z0-9-]+)/$#', $path, $match) !== 1) {
            return false;
        }

        $locale = $match[1] === '' ? $this->locales->default()->code : $match[1];
        $row = Slug::query()->where('locale', $locale)->where('slug', $match[2])->first();

        if (! $row instanceof Slug) {
            return false;
        }

        $model = match (true) {
            $row->product_id !== null => Product::query()->find($row->product_id),
            $row->category_id !== null => Category::query()->find($row->category_id),
            $row->page_id !== null => Page::query()->find($row->page_id),
            $row->post_id !== null => Post::query()->find($row->post_id),
            default => null,
        };

        return $model !== null && $model->status === PublicationStatus::Published;
    }
}
