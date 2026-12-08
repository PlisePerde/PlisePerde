<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * The range each limiter of `security.rate_limits` may be set to (config/rate_limit_bounds.php, ADR 0320).
 */
final class RateLimitBounds
{
    /**
     * @return array{max: int, min_decay_seconds: int, max_decay_seconds: int}
     */
    public static function of(string $limiter): array
    {
        /** @var array{max: int, min_decay_seconds: int} $bounds */
        $bounds = config()->array('rate_limit_bounds.limiters')[$limiter] ?? config()->array('rate_limit_bounds.default');

        return [...$bounds, 'max_decay_seconds' => config()->integer('rate_limit_bounds.max_decay_seconds')];
    }

    /**
     * @param  array<array-key, mixed>  $limits  limiter name => {max, decay_seconds}
     */
    public static function accepts(array $limits): bool
    {
        return array_all($limits, static function (mixed $limit, int|string $name): bool {
            if (! is_array($limit) || ! is_numeric($limit['max'] ?? null) || ! is_numeric($limit['decay_seconds'] ?? null)) {
                return false;
            }

            $bounds = self::of((string) $name);

            return (int) $limit['max'] >= 1 && (int) $limit['max'] <= $bounds['max']
                && (int) $limit['decay_seconds'] >= $bounds['min_decay_seconds'] && (int) $limit['decay_seconds'] <= $bounds['max_decay_seconds'];
        });
    }
}
