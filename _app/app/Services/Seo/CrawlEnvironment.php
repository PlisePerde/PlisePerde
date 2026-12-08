<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Whether this copy of the shop may be crawled at all (SR-15): only production (and the test run, which checks the production
 * output) is; every other environment, or a copy with `SEO_BLOCK_ALL_CRAWLERS` set, blocks every crawler and sends
 * `X-Robots-Tag: noindex, nofollow` on every answer.
 */
final class CrawlEnvironment
{
    public static function isCrawlable(): bool
    {
        return ! config()->boolean('seo.block_all_crawlers') && app()->environment(config()->array('seo.crawlable_environments'));
    }
}
