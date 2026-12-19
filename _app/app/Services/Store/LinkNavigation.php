<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Localization\TurkishText;
use Filament\Facades\Filament;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Str;

/**
 * Decides how a storefront link navigates (PWA-10, PWA-11, PM-14, ONB-03, ONB-04): internal pages swap with
 * "wire:navigate.hover" and are prefetched; external, file, cart, checkout, order and panel links stay plain links.
 * A link to another website opens in the browser in a new tab. The exclusion list is data in config/navigation.php. Inside a Filament panel (which wraps the storefront header and footer) every link
 * stays plain: the panel and the storefront load different assets, so a client-side swap between them is unsafe (CP-14).
 */
#[Scoped]
final class LinkNavigation
{
    private const array WEB_SCHEMES = ['http', 'https'];

    /** @var array<string, true>|null */
    private ?array $excludedSegments = null;

    public function __construct(private readonly Router $router, private readonly TurkishText $text) {}

    /**
     * Attributes to merge into the link's <a> element.
     *
     * @return array<string, bool|string>
     */
    public function attributes(string $href): array
    {
        if ($this->prefetches($href)) {
            return [config()->string('navigation.prefetch_attribute') => true];
        }

        return $this->isOutsideWebLink($href) ? ['rel' => 'noopener', 'target' => '_blank'] : [];
    }

    /**
     * A link to another website: it must not get a handle on this page through window.opener.
     */
    public function isOutsideWebLink(string $href): bool
    {
        $parts = parse_url($href);

        return $parts !== false
            && isset($parts['scheme'], $parts['host'])
            && in_array($this->text->lower($parts['scheme'], 'en'), self::WEB_SCHEMES, true)
            && strcasecmp($parts['host'], request()->getHost()) !== 0;
    }

    public function prefetches(string $href): bool
    {
        // A same-page anchor scrolls; it is not a page to fetch.
        if (Filament::getCurrentPanel() !== null || str_starts_with($href, '#')) {
            return false;
        }

        $parts = parse_url($href);

        if ($parts === false || ! $this->isInternal($parts)) {
            return false;
        }

        $path = $parts['path'] ?? '/';

        // The address of this page with an anchor scrolls too, whether it is written as `#products` or as `/#products`.
        if (($parts['fragment'] ?? '') !== '' && trim($path, '/') === trim(request()->getPathInfo(), '/')) {
            return false;
        }

        if (preg_match(config()->string('urls.extension_pattern'), $path) === 1) {
            return false;
        }

        return ! isset($this->excludedSegments()[$this->pageSegment($path)]);
    }

    /**
     * @param  array{scheme?: string, host?: string, path?: string}  $parts
     */
    private function isInternal(array $parts): bool
    {
        if (isset($parts['scheme']) && ! in_array($this->text->lower($parts['scheme'], 'en'), self::WEB_SCHEMES, true)) {
            return false;
        }

        return ! isset($parts['host']) || strcasecmp($parts['host'], request()->getHost()) === 0;
    }

    /**
     * First path segment after an optional language prefix ("/en/cart/" → "cart").
     */
    private function pageSegment(string $path): string
    {
        $segments = array_values(array_filter(explode('/', $path), static fn (string $segment): bool => $segment !== ''));

        /** @var list<string> $prefixedLocales */
        $prefixedLocales = config('store_pages.prefixed_locales');

        if (count($segments) > 1 && in_array($segments[0], $prefixedLocales, true)) {
            array_shift($segments);
        }

        return $segments[0] ?? '';
    }

    /**
     * @return array<string, true>
     */
    private function excludedSegments(): array
    {
        return $this->excludedSegments ??= array_fill_keys([...$this->storePageSlugs(), ...$this->panelSegments()], true);
    }

    /**
     * @return list<string>
     */
    private function storePageSlugs(): array
    {
        /** @var array<string, array{slugs: array<string, string>}> $pages */
        $pages = config('store_pages.pages');
        /** @var list<string> $keys */
        $keys = config('navigation.no_prefetch.store_pages');

        $slugs = [];

        foreach ($keys as $key) {
            array_push($slugs, ...array_values($pages[$key]['slugs'] ?? []));
        }

        return $slugs;
    }

    /**
     * @return list<string>
     */
    private function panelSegments(): array
    {
        /** @var list<string> $prefixes */
        $prefixes = config('navigation.no_prefetch.route_name_prefixes');

        $segments = [];

        /** @var Route $route */
        foreach ($this->router->getRoutes()->getRoutes() as $route) {
            if (! Str::startsWith((string) $route->getName(), $prefixes)) {
                continue;
            }

            // A panel page of another language is "en/orders": the language code is not the page.
            $segment = $this->pageSegment('/'.$route->uri());

            if ($segment !== '' && ! str_starts_with($segment, '{')) {
                $segments[] = $segment;
            }
        }

        return $segments;
    }
}
