<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The customer reviews page becomes a review ledger (spec 109, ADR-0847, user decision 18.12.2026): under the header a scale says
 * where the reviews come from and states the publication rules, and the ledger lists every approved product and store review in one
 * order, newest first, month by month; all of it is read from the review records. The page's title takes its subject ("Plise Perde
 * Kullanıcı Yorumları"); the guide is rewritten around reading a review (the six signals of a card, the four complaints that recur
 * on marketplaces and their causes, the order the ledger keeps under Article 28/B, writing a review), and its questions move off the
 * content blocks onto the SEO screen, the one place they live (ADR-0802), so the page no longer prints them twice. Title, summary,
 * guide, title tag, description and questions are rewritten in every active language from the reference seeder data; title tag,
 * description and texts carry `{review_count}` and its kin, filled when the page is built.
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-kullanici-yorumlari';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{title: string, summary: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/reviews.json')), true, flags: JSON_THROW_ON_ERROR);
        $locales = DB::table('locales')->pluck('code')->all();

        foreach (array_intersect_key($definition['locales'], array_flip($locales)) as $locale => $row) {
            DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->update([
                'title' => $row['title'],
                'summary' => $row['summary'],
                'content_blocks' => json_encode(PageBlocks::document($row['blocks']), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'content_version' => PageBlocks::VERSION,
                'updated_at' => now(),
            ]);

            $seo = ['meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'], 'faq' => json_encode($row['faq'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()];

            if (DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->exists()) {
                DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->update($seo);
            } else {
                DB::table('seo_metadata')->insert($seo + ['page_id' => $pageId, 'locale' => $locale, 'created_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the old texts are not restored; an editor changes them on the page's screen. */
    public function down(): void {}
};
