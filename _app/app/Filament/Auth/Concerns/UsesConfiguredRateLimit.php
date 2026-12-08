<?php

declare(strict_types=1);

namespace App\Filament\Auth\Concerns;

use App\Services\Security\RateLimits;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Notifications\Notification;

/**
 * Filament's sign-in pages call `rateLimit()` with their own fixed numbers. This replaces those numbers with the named limiter
 * of the page, so every ceiling comes from the security.rate_limits setting (GVN-06, security.md §4).
 */
trait UsesConfiguredRateLimit
{
    /** The key in config/rate-limits.php that rules this page. */
    abstract protected function rateLimiterName(): string;

    /**
     * @param  int  $maxAttempts  ignored: the configured limiter decides
     * @param  int  $decaySeconds  ignored: the configured limiter decides
     * @param  string|null  $method
     * @param  string|null  $component
     */
    protected function rateLimit($maxAttempts, $decaySeconds = 60, $method = null, $component = null): void
    {
        $method ??= debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, limit: 2)[1]['function'];
        $limit = app(RateLimits::class)->values($this->rateLimiterName());

        parent::rateLimit($limit['max'], $limit['decay_seconds'], $method, $component);
    }

    /**
     * One fixed id: a notice that is sent again replaces the one on the screen instead of piling up (TD-242).
     */
    protected function getRateLimitedNotification(TooManyRequestsException $exception): ?Notification
    {
        return parent::getRateLimitedNotification($exception)?->id('rate-limited');
    }
}
