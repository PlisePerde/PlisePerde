<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The hub, the country page and every province, area and district page of the service regions get the text written to the owner's writing
 * rules (docs/01-rules/content-writing.md, CNT-00..31): local content per place, a real statement of what is served there, search texts and
 * a question list in the SEO panel (the one place the questions live). The texts are in `database/seeders/data/service-regions.json`. A page is
 * rewritten only while its first paragraph is still one an earlier seed wrote (`service-regions-previous.json`) or the new one, so a text an
 * editor changed in the panel is never lost; a repeat is harmless. Nothing to undo.
 */
return new class extends Migration
{
    public function up(): void
    {
        /** @var array{hub: array<string, mixed>, regions: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/service-regions.json')), true, flags: JSON_THROW_ON_ERROR);
        /** @var array<string, list<string>> $previous */
        $previous = json_decode((string) file_get_contents(database_path('seeders/data/service-regions-previous.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data, $previous): void {
            foreach ([$data['hub'], ...$data['regions']] as $row) {
                $this->rewrite($row, $previous[(string) $row['slug']] ?? []);
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $oldHashes
     */
    private function rewrite(array $row, array $oldHashes): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', $row['slug'])->value('page_id');

        if ($pageId === null || ! isset($row['blocks']) || $row['blocks'] === []) {
            return;
        }

        $current = DB::table('page_translations')->where('page_id', $pageId)->where('locale', 'tr')->first(['id', 'content_blocks']);

        if ($current === null) {
            return;
        }

        $stored = $this->firstParagraphHash((array) (json_decode((string) $current->content_blocks, true)['blocks'] ?? []));

        if ($stored !== null && ! in_array($stored, $oldHashes, true) && $stored !== $this->firstParagraphHash((array) $row['blocks'])) {
            return;
        }

        DB::table('page_translations')->where('id', $current->id)->update([
            'summary' => $row['summary'],
            'content_blocks' => json_encode(PageBlocks::document((array) $row['blocks']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'content_version' => PageBlocks::VERSION,
            'is_ready' => true,
            'updated_at' => now(),
        ]);

        $seo = [
            'meta_title' => $row['meta_title'], 'meta_description' => $row['meta_description'],
            'faq' => json_encode(array_values((array) ($row['faq'] ?? [])), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
        ];

        if (DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->exists()) {
            DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->update($seo);
        } else {
            DB::table('seo_metadata')->insert($seo + ['page_id' => $pageId, 'locale' => 'tr', 'created_at' => now()]);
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
