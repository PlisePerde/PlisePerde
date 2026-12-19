<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Cache\PageCache\PageCacheWarmer;
use App\Services\Cache\PageCache\WarmUpDue;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pages:warm {--base= : Address of the shop to ask, without a trailing slash (default: the application URL)} {--concurrency=4 : Pages asked at the same time} {--when-due : Only when the stored pages were orphaned since the last run, or that run is an hour old}')]
#[Description('Fill the full-page cache by asking for every page of the sitemaps once')]
final class PagesWarm extends Command
{
    public function handle(WarmUpDue $due): int
    {
        if ($this->option('when-due') && ! $due->isDue()) {
            return self::SUCCESS;
        }

        // Noted before the first request: a change during the run makes the next run due again.
        $due->begin();
        $base = rtrim((string) ($this->option('base') ?: config()->string('app.url')), '/');
        $warmer = new PageCacheWarmer(
            array_values(array_map(strval(...), config()->array('store_pages.prefixed_locales'))),
            config()->integer('page_cache.warm_timeout_seconds'),
        );

        $urls = $warmer->pageUrls($base);

        if ($urls === []) {
            $this->components->error('No page address found in the sitemaps of '.$base.'.');

            return self::FAILURE;
        }

        $result = $warmer->warm($urls, $base, max(1, (int) $this->option('concurrency')));

        $this->components->info($result['warmed'].' of '.count($urls).' pages warmed.');

        foreach ($result['failed'] as $url) {
            $this->components->warn('Not warmed: '.$url);
        }

        return $result['failed'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
