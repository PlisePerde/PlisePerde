<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Adds to a "too many attempts" message how long the visitor has to wait, the form counterpart of the Retry-After header (GVN-08).
 */
final class RetryAfter
{
    private const int SECONDS_PER_MINUTE = 60;

    public static function append(string $message, string $key): string
    {
        $seconds = max(1, RateLimiter::availableIn($key));
        $wait = $seconds < self::SECONDS_PER_MINUTE
            ? trans_choice('rate_limit.seconds', $seconds, ['count' => $seconds])
            : trans_choice('rate_limit.minutes', $minutes = (int) ceil($seconds / self::SECONDS_PER_MINUTE), ['count' => $minutes]);

        return $message.' '.__('rate_limit.retry_after', ['wait' => $wait]);
    }
}
