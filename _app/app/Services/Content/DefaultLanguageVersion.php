<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Seo\ContentAlternates;
use Illuminate\Http\Request;

/**
 * Content that is not published in the visitor's language answers 404, and the error page then links to the version in the main
 * language when that one is on sale or published (ICR-06). The address is kept on the request for the error view.
 */
final readonly class DefaultLanguageVersion
{
    private const string ATTRIBUTE = 'content.default_language_url';

    public function __construct(private ContentAlternates $alternates, private Locales $locales) {}

    public function offer(Request $request, Slug $entry, string $current): void
    {
        $default = $this->locales->default();

        if ($current === $default->code) {
            return;
        }

        $model = match (true) {
            $entry->product_id !== null => Product::query()->find($entry->product_id),
            $entry->category_id !== null => Category::query()->find($entry->category_id),
            $entry->page_id !== null => Page::query()->find($entry->page_id),
            $entry->post_id !== null => Post::query()->find($entry->post_id),
            default => null,
        };

        $url = $model === null ? null : ($this->alternates->for($model, $default->code)[$default->language_tag] ?? null);

        if ($url !== null) {
            $request->attributes->set(self::ATTRIBUTE, $url);
        }
    }

    public function urlFor(Request $request): ?string
    {
        $url = $request->attributes->get(self::ATTRIBUTE);

        return is_string($url) ? $url : null;
    }
}
