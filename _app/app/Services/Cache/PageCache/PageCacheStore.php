<?php

declare(strict_types=1);

namespace App\Services\Cache\PageCache;

use App\Services\Cache\FailSoftCache;
use App\Services\Cart\CurrentCart;
use App\Services\Store\AnnouncementBar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps guest HTML with the per-request CSP nonce and CSRF token swapped for placeholders, and puts the current ones back when a copy
 * is served, so no request-specific value is ever shared between visitors (CRW-17, ONB-06).
 */
final readonly class PageCacheStore
{
    /** The request attribute a controller sets, in seconds, when its page may live in the cache for a shorter time than the default. */
    public const string MAX_AGE_ATTRIBUTE = 'page_cache_max_age';

    public function __construct(private FailSoftCache $cache) {}

    /**
     * @return array{body: string, headers: array<string, string>, cart: bool}|null
     */
    public function get(string $key): ?array
    {
        $entry = $this->cache->get($key);

        if (! is_array($entry) || ! is_string($entry['body'] ?? null) || ! is_array($entry['headers'] ?? null)) {
            return null;
        }

        /** @var array{body: string, headers: array<string, string>, cart?: bool} $entry */
        return ['body' => $entry['body'], 'headers' => $entry['headers'], 'cart' => $entry['cart'] ?? true];
    }

    public function put(string $key, Request $request, Response $response): void
    {
        $body = $this->swap((string) $response->getContent(), $this->current($request), $this->placeholders());
        $headers = [];

        foreach (config()->array('page_cache.stored_headers') as $name) {
            $value = $response->headers->get((string) $name);

            if (is_string($value)) {
                $headers[(string) $name] = $value;
            }
        }

        // A page drawn with a timed announcement is not kept past the moment the bar appears or disappears (CJ-03).
        $change = app(AnnouncementBar::class)->secondsUntilChange();
        $ttl = config()->integer('page_cache.ttl_seconds');
        // A page that carries a line of its own timing (the hand-over day of a product) names how long its copy may live.
        $maxAge = $request->attributes->get(self::MAX_AGE_ATTRIBUTE);
        $ttl = is_int($maxAge) ? min($ttl, $maxAge) : $ttl;

        $this->cache->put($key, ['body' => $body, 'headers' => $headers, 'cart' => $request->attributes->getBoolean(CurrentCart::READ_ATTRIBUTE)], $change === null ? $ttl : min($ttl, $change));
    }

    /**
     * @param  array{body: string, headers: array<string, string>, cart: bool}  $entry
     */
    public function body(array $entry, Request $request): string
    {
        return $this->swap($entry['body'], $this->placeholders(), $this->current($request));
    }

    /**
     * @return array{nonce: string, csrf: string}
     */
    private function current(Request $request): array
    {
        return ['nonce' => (string) Vite::cspNonce(), 'csrf' => $request->hasSession() ? (string) $request->session()->token() : ''];
    }

    /**
     * @return array{nonce: string, csrf: string}
     */
    private function placeholders(): array
    {
        return ['nonce' => config()->string('page_cache.placeholders.nonce'), 'csrf' => config()->string('page_cache.placeholders.csrf')];
    }

    /**
     * @param  array{nonce: string, csrf: string}  $from
     * @param  array{nonce: string, csrf: string}  $to
     */
    private function swap(string $content, array $from, array $to): string
    {
        $pairs = [];

        foreach (['nonce', 'csrf'] as $part) {
            if ($from[$part] !== '') {
                $pairs[$from[$part]] = $to[$part];
            }
        }

        return $pairs === [] ? $content : strtr($content, $pairs);
    }
}
