<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The catalogue pages speak about their fabrics, samples and PDF instead of what a pleated blind is (spec 112, ADR-0856); their questions
 * move to the one FAQ list of the page, and the pleated catalogue opens with a picture of its own. Texts an editor changed since stay.
 */
return new class extends Migration
{
    private const array FILES = ['hub', 'plise', 'honeycomb', 'duet'];

    private const string PLEATED = 'plise-perde-katalog';

    /** The picture of a pleated blind at a window, already in the library as a guide's cover. */
    private const string OPENING_PICTURE = 'plise-perde-nedir.webp';

    public function up(): void
    {
        foreach (self::FILES as $file) {
            /** @var array{locales: array<string, array{slug: string, summary: string, meta_title: string, replaces_meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $definition */
            $definition = json_decode((string) file_get_contents(database_path('seeders/data/catalogs/'.$file.'.json')), true, 512, JSON_THROW_ON_ERROR);

            foreach ($definition['locales'] as $locale => $text) {
                $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $text['slug'])->value('page_id');

                // The old meta title marks a page nobody has rewritten since.
                $isOld = $pageId !== null && DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->where('meta_title', $text['replaces_meta_title'])
                    ->update(['meta_title' => $text['meta_title'], 'meta_description' => $text['meta_description'], 'faq' => $this->encode($text['faq']), 'updated_at' => now()]) > 0;

                if ($isOld) {
                    DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)
                        ->update(['summary' => $text['summary'], 'content_blocks' => $this->encode(PageBlocks::document($text['blocks'])), 'updated_at' => now()]);
                }
            }
        }

        $pleated = DB::table('slugs')->where('locale', 'tr')->where('slug', self::PLEATED)->value('page_id');
        $picture = DB::table('media')->where('file_name', self::OPENING_PICTURE)->orderBy('id')->value('id');

        if ($pleated !== null && $picture !== null) {
            DB::table('pages')->where('id', $pleated)->whereNull('cover_media_id')->update(['cover_media_id' => $picture, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only. */
    public function down(): void {}

    /**
     * @param  array<mixed>  $value
     */
    private function encode(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
};
