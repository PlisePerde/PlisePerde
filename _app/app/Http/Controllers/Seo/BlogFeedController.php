<?php

declare(strict_types=1);

namespace App\Http\Controllers\Seo;

use App\Services\Content\BlogFeed;
use App\Services\Localization\Locales;
use App\Services\Seo\DocumentCache;
use App\Services\Seo\DocumentResponse;
use App\Services\Seo\RouteAlternates;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The blog feed of a language, /feed.xml for the default language and /{locale}/feed.xml for the others (spec 093, RSS 2.0). It is
 * served only where the blog itself is indexable, from the same document cache as the sitemaps, so it never lags the page.
 */
final readonly class BlogFeedController
{
    public function __construct(private BlogFeed $feed, private DocumentCache $cache, private Locales $locales, private RouteAlternates $routes) {}

    public function __invoke(Request $request): Response
    {
        $locale = (string) $request->route('locale');

        abort_unless(in_array($locale, $this->locales->codes(), true) && $this->routes->indexable('blog', $locale), 404);

        return DocumentResponse::make($this->cache->remember('blog-feed:'.$locale, fn (): array => $this->feed->build($locale)), 'application/rss+xml; charset=UTF-8');
    }
}
