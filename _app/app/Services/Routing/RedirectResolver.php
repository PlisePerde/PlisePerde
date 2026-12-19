<?php

declare(strict_types=1);

namespace App\Services\Routing;

use App\Models\Redirect;
use App\Services\Cache\CacheVersions;
use App\Services\Cache\FailSoftCache;
use App\ValueObjects\RemovedAddress;
use App\ValueObjects\ResolvedRedirect;

/**
 * The one place that answers "where does this old address lead?" (URL-32, URL-49, URL-52): the redirect table, the former names of
 * system pages, and removed content. A target that was itself removed is followed here, so a visitor never meets two hops. The URL
 * normaliser and the content resolver both ask it.
 */
final readonly class RedirectResolver
{
    private const int TTL_SECONDS = 3600;

    public function __construct(private RemovedContent $removed, private StorePages $pages, private CacheVersions $versions, private FailSoftCache $cache) {}

    public function resolve(string $path): ?ResolvedRedirect
    {
        $stored = $this->stored($path);

        if ($stored instanceof ResolvedRedirect) {
            return $stored;
        }

        $renamed = $this->formerSystemPage($path);

        if ($renamed !== null) {
            return new ResolvedRedirect(301, $renamed);
        }

        $removed = $this->removed->at($path);

        return $removed instanceof RemovedAddress && $removed->replacementPath !== null ? new ResolvedRedirect(301, $removed->replacementPath) : null;
    }

    /**
     * A live row of the redirect table for exactly this path.
     */
    public function stored(string $path): ?ResolvedRedirect
    {
        if (strlen($path) > config()->integer('urls.max_path_length')) {
            return null;
        }

        $redirect = $this->row($path);

        if (! $redirect instanceof Redirect) {
            return null;
        }

        $target = $redirect->target_path;

        // A target outside the site is never followed (open redirect, URL-53).
        if ($redirect->status_code === ResolvedRedirect::GONE || $target === null || ! str_starts_with($target, '/') || str_starts_with($target, '//')) {
            return ResolvedRedirect::gone($redirect);
        }

        $removed = $this->removed->at($target);

        if ($removed instanceof RemovedAddress) {
            return $removed->replacementPath === null ? ResolvedRedirect::gone($redirect) : new ResolvedRedirect($redirect->status_code, $removed->replacementPath, $redirect);
        }

        return new ResolvedRedirect($redirect->status_code, $target, $redirect);
    }

    /**
     * The live row for this path, read through the cache (ADR-0004). Only rows that exist are cached, so made-up paths cannot fill the
     * store; the expiry is checked on every read and every write to the table bumps the version (RedirectObserver, RedirectManager).
     */
    private function row(string $path): ?Redirect
    {
        // "%c4%b1" and "%C4%B1" are one character (RFC 3986 6.2.2.1); the table holds the upper-case form.
        $path = (string) preg_replace_callback('/%[0-9a-fA-F]{2}/', static fn (array $octet): string => strtr($octet[0], 'abcdef', 'ABCDEF'), $path);
        $key = 'redirect:v'.$this->versions->current(CacheVersions::REDIRECTS).':'.sha1($path);
        $attributes = $this->cache->get($key);

        if (! is_array($attributes)) {
            $found = Redirect::query()->where('source_path', $path)->first();

            if (! $found instanceof Redirect) {
                return null;
            }

            $attributes = $found->getAttributes();
            $this->cache->put($key, $attributes, self::TTL_SECONDS);
        }

        $redirect = (new Redirect)->newFromBuilder($attributes);

        return $redirect->expires_at === null || $redirect->expires_at->isFuture() ? $redirect : null;
    }

    private function formerSystemPage(string $path): ?string
    {
        /** @var array<string, array<string, string>> $former */
        $former = config('store_pages.former_slugs');
        $default = config()->string('store_pages.default_locale');

        foreach ($former as $locale => $names) {
            $prefix = $locale === $default ? '/' : '/'.$locale.'/';

            foreach ($names as $slug => $page) {
                if (str_starts_with($path, $prefix.$slug.'/')) {
                    return $this->pages->path($page, $locale).substr($path, strlen($prefix.$slug.'/'));
                }
            }
        }

        return null;
    }
}
