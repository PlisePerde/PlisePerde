<?php

declare(strict_types=1);

use App\Services\Content\PageBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The video page's own texts (spec 110, user go-ahead 19.12.2026): the introduction, the article with its tables and lists, the search
 * title and description, and the questions, in the five languages from `database/seeders/data/info-pages/videos.json`. A language whose
 * article an editor has already written, or that already has search data, is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $pageId = DB::table('info_pages')->where('info_key', 'videos')->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array{locales: array<string, array{summary: string, meta_title: string, meta_description: string, blocks: list<array<string, mixed>>, faq: list<array{question: string, answer: string}>}>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/info-pages/videos.json')), true, flags: JSON_THROW_ON_ERROR);
        $now = now();

        foreach ($data['locales'] as $locale => $row) {
            $translation = DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first();

            if ($translation === null) {
                continue;
            }

            $current = json_decode((string) $translation->content_blocks, true);

            if (($current['blocks'] ?? []) === []) {
                DB::table('page_translations')->where('id', $translation->id)->update([
                    'summary' => $row['summary'], 'content_blocks' => json_encode(PageBlocks::document($row['blocks']), JSON_THROW_ON_ERROR),
                    'content_version' => PageBlocks::VERSION, 'updated_at' => $now,
                ]);
            }

            $seo = DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->first();

            if ($seo === null) {
                DB::table('seo_metadata')->insert([
                    'page_id' => $pageId, 'locale' => $locale, 'meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'],
                    'faq' => json_encode($row['faq'], JSON_THROW_ON_ERROR), 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // The texts are the editor's from here on; nothing is taken back.
    }
};
