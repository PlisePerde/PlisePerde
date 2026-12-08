<?php

declare(strict_types=1);

namespace App\Services\Security\Crawlers;

use App\Services\Security\RateLimits;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * The `crawlable` limiter of rate limited addresses that search engines read: a verified crawler gets a much higher ceiling, so
 * it does not meet a 429 (CRW-11). Ordinary pages carry no application limit at all.
 */
final readonly class CrawlableRateLimit
{
    public const string NAME = 'crawlable';

    public function register(): void
    {
        RateLimiter::for(self::NAME, static function (Request $request): Limit {
            if (app(VerifiedCrawlers::class)->isVerified($request)) {
                return Limit::perMinute(config()->integer('crawlers.verified_requests_per_minute'))->by('crawler:'.$request->ip());
            }

            // Everybody else has the ceiling of the `security.rate_limits` setting (GVN-06).
            $values = app(RateLimits::class)->values('merchant_feed');

            return Limit::perSecond($values['max'], $values['decay_seconds'])->by((string) $request->ip());
        });
    }
}
