<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Models\Slug;
use App\Services\Localization\Locales;
use App\Services\Routing\PathCase;
use App\Services\Routing\RedirectResolver;
use App\Services\Routing\SlugLookup;
use App\Services\Routing\TrailingSlashPolicy;
use App\Settings\GeneralSettings;

/**
 * The stored form of a link an editor typed to this site (URL-68, routing.md §4.3): a site-relative path with the right language
 * code, lower case, single slashes, a trailing slash on pages, and the current address of content that has moved. Links to
 * other sites are returned unchanged.
 */
final readonly class InternalLinks
{
    public function __construct(
        private Locales $locales,
        private PathCase $case,
        private TrailingSlashPolicy $policy,
        private SlugLookup $slugs,
        private RedirectResolver $redirects,
    ) {}

    /**
     * @param  string  $locale  the language of the text the link belongs to
     */
    public function canonical(string $link, string $locale): string
    {
        $link = trim($link);
        $relative = $this->sitePart($link);

        if ($relative === null) {
            return $link;
        }

        $split = strcspn($relative, '?#');
        $path = $this->case->canonical((string) preg_replace('#/{2,}#', '/', substr($relative, 0, $split)));
        $default = $this->locales->default()->code;

        if ($path === '/'.$default || str_starts_with($path, '/'.$default.'/')) {
            $path = substr($path, strlen($default) + 1);
        }

        $path = $path === '' ? '/' : $path;

        if (! $this->policy->exempts($path)) {
            $path = rtrim($path, '/').'/';
        }

        $path = $this->inLanguage($path, $locale, $default);

        return ($this->redirects->stored($path)->targetPath ?? $path).substr($relative, $split);
    }

    /**
     * The path, query and fragment of a link to this site; null for anything else.
     */
    private function sitePart(string $link): ?string
    {
        if (str_starts_with($link, '/')) {
            return str_starts_with($link, '//') || str_contains($link, '\\') ? null : $link;
        }

        $parts = parse_url($link);
        $site = parse_url((string) rescue(static fn (): string => app(GeneralSettings::class)->site_url, '', false));

        if (! is_array($parts) || ! is_array($site) || ! isset($parts['scheme'], $parts['host'], $site['host']) || ! in_array($parts['scheme'], ['http', 'https'], true) || isset($parts['user']) || isset($parts['port']) !== isset($site['port'])) {
            return null;
        }

        if ($this->bareHost($parts['host']) !== $this->bareHost($site['host'])) {
            return null;
        }

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    private function bareHost(string $host): string
    {
        $host = TrailingSlashPolicy::lowercase($host);

        return str_starts_with($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * A prefix-less address typed in a translated text gets that language's prefix when the slug exists only there.
     */
    private function inLanguage(string $path, string $locale, string $default): string
    {
        if ($locale === $default || preg_match('#^/([a-z0-9]+(?:-[a-z0-9]+)*)/$#', $path, $match) !== 1) {
            return $path;
        }

        return ! $this->slugs->find($default, $match[1]) instanceof Slug && $this->slugs->find($locale, $match[1]) instanceof Slug
            ? '/'.$locale.$path
            : $path;
    }
}
