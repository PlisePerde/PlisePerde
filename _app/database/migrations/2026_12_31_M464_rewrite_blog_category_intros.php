<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The introductions of the four blog categories get the length and the marks the writing rules ask of every paragraph
 * (docs/01-rules/content-writing.md, CNT-03, CNT-23): 75 to 120 words with one bold, one italic and one underlined phrase. The texts are in
 * `database/seeders/data/blog/categories.json`. A language is rewritten only while its introduction is the earlier seed text or the new
 * one, so a text an editor changed in the panel is never lost; a repeat is harmless. Nothing to undo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $active = app(Locales::class)->codes();

        /** @var array{categories: list<array{previous: array<string, string>, locales: array<string, array{slug: string, intro: string}>}>} $definition */
        $definition = json_decode((string) file_get_contents(database_path('seeders/data/blog/categories.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($definition, $active): void {
            foreach ($definition['categories'] as $category) {
                foreach (array_intersect_key($category['locales'], array_flip($active)) as $locale => $row) {
                    $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');
                    $stored = $pageId === null ? null : DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'content_blocks']);

                    if ($stored === null) {
                        continue;
                    }

                    $current = $this->plain((string) (json_decode((string) $stored->content_blocks, true)['blocks'][0]['text'] ?? ''));

                    if ($current !== $this->plain($category['previous'][$locale] ?? '') && $current !== $this->plain($row['intro'])) {
                        continue;
                    }

                    DB::table('page_translations')->where('id', $stored->id)->update([
                        'content_blocks' => json_encode(PageBlocks::document([['type' => 'paragraph', 'text' => '<p>'.$row['intro'].'</p>']]), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    private function plain(string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', RichText::plain($html)));
    }

    public function down(): void {}
};
