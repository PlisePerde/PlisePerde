<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The colours page becomes a swatch book (spec 107, ADR-0845, user decision 18.12.2026): above the guide, every fabric colour of the
 * published made-to-measure blinds hangs as a pleated strip in its tone group, a colour by model map links each colour to the product
 * of every model that carries it, and the profile colours follow; all of it is read from the colour, product and option records. The
 * guide is rewritten around what no other page says: how a colour splits light into reflected, absorbed and passed parts, why a dark
 * blind warms a room, glare and night privacy, the facade, fading (ISO 105-B02), matching the profile to the frame, the colour names
 * and the way to judge a sample. Summary, guide, title tag, description and questions are rewritten in every active language from the
 * reference seeder data; title, description and texts carry `{colour_count}` and its kin, filled when the page is built. The page is
 * signed by the shop's own author; its questions live only on the SEO screen (ADR-0802).
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-renkleri';

    private const string AUTHOR = '01M8M73GZW2NB75YJ3J7WZ4ACW';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{summary: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/colours.json')), true, flags: JSON_THROW_ON_ERROR);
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
