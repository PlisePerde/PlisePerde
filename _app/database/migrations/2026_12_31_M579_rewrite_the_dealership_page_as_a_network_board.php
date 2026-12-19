<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The dealership page becomes a network board (spec 108, ADR-0846, user decision 18.12.2026): above the guide, every province of
 * Türkiye stands as a plate code and every European country of the network as a flag, read from the province, sales zone and
 * dealer network settings; a five-stop track shows the way from the form to the first dealer price. The guide is rewritten around
 * what no other page says: who a dealer is, how the dealer price is formed, the order path inside Türkiye, the customs union and the
 * A.TR certificate, why Switzerland and Liechtenstein stand apart, what makes an application strong and the common mistakes.
 * Summary, guide, title tag, description and questions are rewritten in every active language from the reference seeder data;
 * the texts carry `{dealer_province_count}` and its kin, filled when the page is built. The questions live only on the SEO screen
 * (ADR-0802).
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-bayilik';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{summary: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/corporate/dealership.json')), true, flags: JSON_THROW_ON_ERROR);
        $locales = DB::table('locales')->pluck('code')->all();

        foreach (array_intersect_key($definition['locales'], array_flip($locales)) as $locale => $row) {
            DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->update([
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
