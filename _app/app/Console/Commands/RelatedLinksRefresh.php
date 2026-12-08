<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Services\Content\RelatedLinks\RelatedLinkCandidates;
use App\Services\Content\RelatedLinks\RelatedLinkSets;
use App\Services\Localization\Locales;
use Illuminate\Console\Command;

/**
 * Recomputes the automatic related-link suggestions of every page and language whose text, or whose pool of targets, changed
 * since the last run (ADR-0789). `--force` recomputes everything.
 */
final class RelatedLinksRefresh extends Command
{
    protected $signature = 'related-links:refresh {--locale= : Only this language} {--type= : Only product, category, page or post} {--force : Recompute even when nothing changed}';

    protected $description = 'Recompute the automatic related-link suggestions of pages whose content changed';

    public function handle(RelatedLinkSets $sets, Locales $locales): int
    {
        if (! $sets->available()) {
            $this->warn('The related link tables do not exist yet (sql/ic-baglantilar-tablolari.sql); nothing to refresh.');

            return self::SUCCESS;
        }

        RelatedLinkCandidates::flush();
        $only = $this->option('locale');
        $type = $this->option('type');
        $models = ['product' => Product::class, 'category' => Category::class, 'page' => Page::class, 'post' => Post::class];
        $refreshed = 0;
        $skipped = 0;

        foreach ($locales->active() as $locale) {
            if (is_string($only) && $only !== '' && $only !== $locale->code) {
                continue;
            }

            foreach ($models as $name => $class) {
                if (is_string($type) && $type !== '' && $type !== $name) {
                    continue;
                }

                $class::query()->with('translations')->orderBy('id')->chunkById(200, function ($chunk) use (&$refreshed, &$skipped, $sets, $locale, $name): void {
                    foreach ($chunk as $model) {
                        $id = (int) $model->getKey();

                        if ($model->translation($locale->code) === null) {
                            continue;
                        }

                        if (! $this->option('force') && $sets->isCurrent($name, $id, $locale->code)) {
                            $skipped++;

                            continue;
                        }

                        $sets->refresh($name, $id, $locale->code);
                        $refreshed++;
                    }
                });
            }
        }

        $this->info('Related links: '.$refreshed.' recomputed, '.$skipped.' unchanged.');

        return self::SUCCESS;
    }
}
