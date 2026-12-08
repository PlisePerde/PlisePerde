<?php

declare(strict_types=1);

namespace App\Services\Cache;

use Closure;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Reads on the storefront must survive an unreachable cache store (caching-performance.md, edge cases): the value is then built without
 * the cache, the failure is reported once per request and the page opens. Locks and once-a-day markers deliberately do not go through
 * here: for them "no cache" must stay a failure.
 */
#[Singleton]
final class FailSoftCache
{
    private ?Throwable $reported = null;

    /**
     * @template TDefault
     *
     * @param  TDefault  $default
     * @return mixed|TDefault
     */
    public function get(string $key, mixed $default = null): mixed
    {
        try {
            return Cache::get($key, $default);
        } catch (Throwable $exception) {
            $this->failed($exception);

            return $default;
        }
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed> every key that is stored; a failing store returns none
     */
    public function many(array $keys): array
    {
        try {
            return array_filter(Cache::many($keys), static fn (mixed $value): bool => $value !== null);
        } catch (Throwable $exception) {
            $this->failed($exception);

            return [];
        }
    }

    public function put(string $key, mixed $value, int $seconds): void
    {
        try {
            Cache::put($key, $value, $seconds);
        } catch (Throwable $exception) {
            $this->failed($exception);
        }
    }

    /**
     * Like Cache::remember(), but a failing store only costs the cache: the value is built exactly once either way, and an exception
     * of the builder itself is never swallowed.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $build
     * @return TValue
     */
    public function remember(string $key, int $seconds, Closure $build): mixed
    {
        $cached = $this->get($key);

        if ($cached !== null) {
            return $cached;
        }

        $value = $build();
        $this->put($key, $value, $seconds);

        return $value;
    }

    public function failed(Throwable $exception): void
    {
        // The same outage fails every read of the request; one report tells the story.
        if ($this->reported instanceof Throwable && $this->reported->getMessage() === $exception->getMessage()) {
            return;
        }

        $this->reported = $exception;
        report($exception);
    }
}
