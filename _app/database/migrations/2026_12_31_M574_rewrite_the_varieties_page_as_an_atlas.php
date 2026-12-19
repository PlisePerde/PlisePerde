<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The varieties page becomes a classification atlas (spec 106, ADR-0843, user decision 18.12.2026): a tree drawn from the published
 * category, system, mounting and usage area pages splits pleated blinds along four axes, every variety a link to the page that owns it.
 * The guide is rewritten around what no other page says: the movement classes of EN 13120, the manufacturers' VS and F codes, the names
 * that get confused (duo, Duette, honeycomb) and how the axes limit each other; families, prices and mechanics stay on their own pages.
 * Summary, guide, title tag, description and questions are rewritten in every active language from the reference seeder data; title and
 * description carry `{year}` and the atlas tokens, filled when the page is built. The page is signed by the shop's own author; its
 * questions live only on the SEO screen (ADR-0802).
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-cesitleri';

    private const string AUTHOR = '01M8M73GZW2NB75YJ3J7WZ4ACW';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{summary: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/varieties.json')), true, flags: JSON_THROW_ON_ERROR);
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

        $authorId = DB::table('users')->where('public_id', self::AUTHOR)->value('id');

        if ($authorId !== null) {
            DB::table('pages')->where('id', $pageId)->whereNull('author_user_id')->update(['author_user_id' => $authorId, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the old guide is not restored; an editor changes the texts on the page's screen. */
    public function down(): void {}
};
