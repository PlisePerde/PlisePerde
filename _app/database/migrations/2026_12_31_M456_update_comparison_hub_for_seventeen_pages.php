<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Database\Seeders\Reference\ComparisonFaqSplitter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The comparisons hub counts seventeen comparison pages instead of twelve: the two introduction paragraphs, the priority list and the summary
 * matrix (five new rows) are taken from `comparisons-hub.json`. A language is rewritten only while its introduction still holds the old
 * count, so a text an editor changed is left alone. The questions stay in the SEO list (M453). Nothing to undo.
 */
return new class extends Migration
{
    /** The words of the introduction that still name twelve pages, per language. */
    private const array OLD_COUNT = [
        'tr' => 'Bu sayfa on iki rakibi',
        'en' => 'weighs twelve rivals',
        'de' => 'wägt zwölf Konkurrenten',
        'fr' => 'pèse douze rivaux',
        'nl' => 'weegt twaalf concurrenten',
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
            $intro = (string) ($current[0]['text'] ?? '');

            if ($row === null || ! str_contains($intro, self::OLD_COUNT[$translation->locale] ?? "\0")) {
                continue;
            }

            $blocks = $splitter->split($row['blocks'])['blocks'];
            DB::table('page_translations')->where('id', $translation->id)->update(['content_blocks' => json_encode(PageBlocks::document($blocks), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
