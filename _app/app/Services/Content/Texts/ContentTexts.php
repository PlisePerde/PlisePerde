<?php

declare(strict_types=1);

namespace App\Services\Content\Texts;

use App\Models\User;
use App\Services\Cache\CacheVersions;

/**
 * Brings the versioned content texts into a shop (ADR 0755): translations first, then the pages that link to them, the imprint
 * and the short texts. Every step writes only over the known earlier text or an empty field, so it can be repeated and run on
 * the live shop.
 */
final readonly class ContentTexts
{
    public function __construct(private PostTexts $posts, private PageTexts $pages, private ImprintTexts $imprint, private SmallTexts $small, private CacheVersions $cache) {}

    public function apply(User $actor, bool $dryRun = false): TextReport
    {
        $report = new TextReport;

        $this->posts->apply($actor, $report, $dryRun);
        $this->pages->apply($actor, $report, $dryRun);
        $this->imprint->apply($report, $dryRun);
        $this->small->apply($actor, $report, $dryRun);

        if (! $dryRun && $report->writtenLines() !== []) {
            $this->cache->bump(CacheVersions::PAGE);
            $this->cache->bump(CacheVersions::SITEMAP);
        }

        return $report;
    }
}
