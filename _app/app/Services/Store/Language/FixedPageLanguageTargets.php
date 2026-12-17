<?php

declare(strict_types=1);

namespace App\Services\Store\Language;

use App\Models\User;
use App\Services\Content\AuthorPages;
use App\Services\Legal\LegalPages;
use App\Services\Localization\Locales;
use App\Services\Newsletter\NewsletterConfirmUrl;
use App\Services\Orders\OrderLinks;
use App\Services\Reviews\ReviewLinks;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\StorePages;
use App\Services\Routing\TokenPageUrl;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * The equivalents of the pages that have their own route: the localized shop pages (config/store_pages.php), the legal documents
 * and the pages reached by a mailed or signed link.
 */
final readonly class FixedPageLanguageTargets
{
    public function __construct(
        private Locales $locales,
        private ContentUrl $urls,
        private StorePages $pages,
        private LegalPages $legal,
        private AuthorPages $authors,
        private OrderLinks $orderLinks,
        private ReviewLinks $reviewLinks,
        private BlogLanguageQuery $blog,
        private SearchLanguageQuery $search,
    ) {}

    /**
     * @return array<string, string> language code => site-relative address; a language without an equivalent is left out
     */
    public function for(Request $request, Route $route, string $current): array
    {
        $name = (string) $route->getName();
        $targets = [];

        $published = str_starts_with($name, 'legal.') ? $this->legal->publishedLocales((string) ($route->defaults['code'] ?? '')) : [];

        foreach ($this->locales->active() as $locale) {
            $address = match (true) {
                $name === 'home', $name === 'home.locale' => LanguageAddress::build($this->urls->home($locale->code), LanguageAddress::query($request)),
                str_starts_with($name, 'legal.') => $this->legalPage($request, (string) ($route->defaults['code'] ?? ''), $locale->code, isset($published[$locale->code])),
                str_starts_with($name, 'token.') => $this->tokenPage($request, $route, $name, $locale->code),
                str_starts_with($name, 'newsletter.confirm') => $this->newsletterPage($request, $route, $locale->code),
                default => $this->storePage($request, $route, $name, $current, $locale->code),
            };

            if ($address !== null) {
                $targets[$locale->code] = $address;
            }
        }

        return $targets;
    }

    private function legalPage(Request $request, string $code, string $target, bool $published): ?string
    {
        $slug = $this->legal->slug($code, $target);

        return $published && $slug !== null ? LanguageAddress::build($this->urls->path($slug, $target), LanguageAddress::query($request)) : null;
    }

    private function tokenPage(Request $request, Route $route, string $name, string $target): ?string
    {
        $key = explode('.', $name)[1] ?? '';

        if (! isset(config()->array('token_pages.'.$key.'.slugs')[$target])) {
            return null;
        }

        $token = $route->parameter('token');

        return LanguageAddress::build(TokenPageUrl::path($key, $target, is_string($token) ? $token : null), LanguageAddress::query($request));
    }

    private function newsletterPage(Request $request, Route $route, string $target): ?string
    {
        $token = $route->parameter('token');

        return is_string($token) && isset(config()->array('newsletter.confirm_slugs')[$target])
            ? LanguageAddress::build(NewsletterConfirmUrl::path($target, $token), LanguageAddress::query($request))
            : null;
    }

    private function storePage(Request $request, Route $route, string $name, string $current, string $target): ?string
    {
        /** @var array<string, array{slugs: array<string, string>, suffix?: string}> $pages */
        $pages = config('store_pages.pages');
        $key = isset($pages[$name]) ? $name : (string) preg_replace('/\.[a-z]{2}$/', '', $name);

        if (! isset($pages[$key]['slugs'][$target])) {
            return null;
        }

        if (isset($pages[$key]['suffix'])) {
            $publicId = $route->parameter('publicId');

            return is_string($publicId) ? $this->pageWithId($request, $key, $publicId, $current, $target) : null;
        }

        $query = LanguageAddress::query($request);

        if ($target !== $current) {
            $query = match ($key) {
                'blog' => $this->blog->translate($query, $current, $target),
                'search' => $this->search->translate($query, $current, $target),
                default => $query,
            };
        }

        return LanguageAddress::build($this->pages->path($key, $target), $query);
    }

    private function pageWithId(Request $request, string $key, string $publicId, string $current, string $target): ?string
    {
        $path = $this->pages->pathWithId($key, $publicId, $target);

        if ($target === $current) {
            return LanguageAddress::current($request);
        }

        if ($key === 'blog.author') {
            $author = $this->authors->find($publicId, $current);

            return $author instanceof User && $this->authors->hasPosts($author->id, $target) ? LanguageAddress::build($this->authors->path($author, $target), LanguageAddress::query($request)) : null;
        }

        // A guest's signed link covers the path, so the other language gets its own signature with the same expiry.
        $signed = $key === 'review.form' ? $this->reviewLinks->reissued($request, $path) : $this->orderLinks->reissued($request, $path);

        return $signed ?? LanguageAddress::build($path, LanguageAddress::query($request));
    }
}
