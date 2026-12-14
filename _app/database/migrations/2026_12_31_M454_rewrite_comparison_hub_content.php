<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Database\Seeders\Reference\ComparisonFaqSplitter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The comparisons hub gets the text written to the owner's writing rules (docs/01-rules/content-writing.md, CNT-00..31): Turkish first,
 * then the four other languages from it. The text is the one in `comparisons-hub.json`. A language whose introduction an editor already
 * changed is left alone, so no text written by hand is lost. The questions stay in the SEO list (M453). Nothing to undo.
 */
return new class extends Migration
{
    /** The first words of the introduction the earlier version seeded, per language. */
    private const array OLD_INTRO = [
        'tr' => '<p>Plise perde almadan önce çoğu kişi onu başka bir sistemle',
        'en' => '<p>Before buying a pleated blind, most people compare it wit',
        'de' => '<p>Bevor die meisten ein Plissee kaufen, vergleichen sie es ',
        'fr' => '<p>Avant d&#039;acheter un store plissé, la plupart des gens',
        'nl' => '<p>Voordat ze een plisségordijn kopen, vergelijken de meeste',
    ];

    public function up(): void
    {
        $hub = Page::query()->where('kind', Page::KIND_COMPARISON_HUB)->first();

        if (! $hub instanceof Page) {
            return;
        }

        $data = json_decode((string) file_get_contents(database_path('seeders/data/comparison-pages/comparisons-hub.json')), true, 512, JSON_THROW_ON_ERROR);
        $splitter = new ComparisonFaqSplitter;

        foreach (DB::table('page_translations')->where('page_id', $hub->id)->get(['id', 'locale', 'content_blocks']) as $translation) {
            $row = $data['locales'][$translation->locale] ?? null;
            $current = (array) (json_decode((string) $translation->content_blocks, true)['blocks'] ?? []);
            $intro = (string) (($current[0]['text'] ?? ''));

            if ($row === null || ! str_starts_with($intro, self::OLD_INTRO[$translation->locale] ?? "\0")) {
                continue;
            }

            $blocks = $splitter->split($row['blocks'])['blocks'];
            DB::table('page_translations')->where('id', $translation->id)->update(['content_blocks' => json_encode(PageBlocks::document($blocks), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
