<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The hook mounting page speaks of glass balconies only (user rule 16.12.2026, confirmed 18.12.2026; ADR-0844): it used to offer the
 * hook for the opening sash of a PVC window too. The page now says which glass takes the hook (folding and sliding balcony panels, not
 * the fixed part, not a window or a door), how the four hooks sit on the frame, the six steps, the faults and their fixes, removal, and
 * which of the screwed, adhesive, portray and bracket types a window takes instead. Summary, guide, title tag, description and questions
 * are rewritten in every active language from `database/seeders/data/mountings/hook.json`; the questions live only on the SEO screen
 * (ADR-0802). Forward only.
 */
return new class extends Migration
{
    private const string SLUG = 'kancali-plise-perde';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{summary: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/mountings/hook.json')), true, flags: JSON_THROW_ON_ERROR);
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

    /** Forward only: the old text offered the hook for windows and is not restored; an editor changes the texts on the page's screen. */
    public function down(): void {}
};
