<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use App\Services\Localization\Locales;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The installation hub and its six mounting type pages get the text written to the owner's writing rules (docs/01-rules/content-writing.md,
 * CNT-00..31) in Turkish and, from it, in the four other languages: the hub chooses between the types and each type page tells about its own
 * way of mounting only (the systems, measuring and the usage areas have their own pages), the titles and addresses are unchanged, and the
 * questions move to the FAQ list of the SEO panel, the one place that list is edited and drawn. The texts are in
 * `database/seeders/data/mountings/*.json`; the research behind them is `docs/research/mounting-pages.md`. A language of a page is rewritten
 * only while its first paragraph is one an earlier seed wrote (`mountings-previous.json`) or the new one, so a text an editor changed in the
 * panel is never lost; a repeat is harmless. Nothing to undo.
 */
return new class extends Migration
{
    private const array FILES = ['hub', 'screw', 'adhesive', 'hook', 'portray', 'bracket', 'motor'];

    public function up(): void
    {
        $active = app(Locales::class)->codes();
        /** @var array<string, array<string, list<string>>> $previous */
        $previous = json_decode((string) file_get_contents(database_path('seeders/data/mountings-previous.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($active, $previous): void {
            foreach (self::FILES as $file) {
                /** @var array{kind: string, locales: array<string, array<string, mixed>>} $definition */
                $definition = json_decode((string) file_get_contents(database_path('seeders/data/mountings/'.$file.'.json')), true, flags: JSON_THROW_ON_ERROR);

                foreach (array_intersect_key($definition['locales'], array_flip($active)) as $locale => $row) {
                    $this->rewrite((string) $locale, $row, $previous[$file][$locale] ?? []);
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $oldHashes
     */
    private function rewrite(string $locale, array $row, array $oldHashes): void
    {
        $pageId = DB::table('slugs')->where('locale', $locale)->where('slug', $row['slug'])->value('page_id');

        if ($pageId === null || ! isset($row['blocks']) || $row['blocks'] === []) {
            return;
        }

        $current = DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'content_blocks']);

        if ($current === null) {
            return;
        }

        $stored = $this->firstParagraphHash((array) (json_decode((string) $current->content_blocks, true)['blocks'] ?? []));

        if ($stored !== null && ! in_array($stored, $oldHashes, true) && $stored !== $this->firstParagraphHash((array) $row['blocks'])) {
            return;
        }

        DB::table('page_translations')->where('id', $current->id)->update([
            'title' => $row['title'], 'summary' => $row['summary'],
            'content_blocks' => json_encode(PageBlocks::document((array) $row['blocks']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'content_version' => PageBlocks::VERSION, 'is_ready' => true, 'updated_at' => now(),
        ]);

        $seo = [
            'meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'],
            'faq' => json_encode(array_values((array) ($row['faq'] ?? [])), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
        ];

        if (DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->exists()) {
            DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', $locale)->update($seo);
        } else {
            DB::table('seo_metadata')->insert($seo + ['page_id' => $pageId, 'locale' => $locale, 'created_at' => now()]);
        }
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     */
    private function firstParagraphHash(array $blocks): ?string
    {
        foreach ($blocks as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'paragraph') {
                return sha1(RichText::plain((string) ($block['text'] ?? '')));
            }
        }

        return null;
    }

    public function down(): void {}
};
