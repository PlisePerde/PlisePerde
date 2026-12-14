<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Canakkale, Kastamonu, Bilecik, Mus and Gaziantep province pages are rewritten (14.12.2026, the eighth local-originality pass after M494); the history and the produce of the places are gone; the sentences they shared with other province pages and the travel-guide texts are gone: the
 * sentences they shared with other province pages are new, and the SEO panel holds more questions of their own (the one place the questions live). The text is in `database/seeders/data/service-regions.json`. A page is rewritten only while its first paragraph is still the one
 * the earlier seed wrote or the new one, so a text an editor changed in the panel is kept; a repeat is harmless. Nothing to undo.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> slug => sha1 of the plain first paragraph the earlier seed wrote (as seeded and as stored with its entities) */
    private const array EARLIER_FIRST_PARAGRAPH = [
        'canakkale-plise-perde' => ['068d70c32842b4a98c64d62e96bcda99cbbf709d'],
        'kastamonu-plise-perde' => ['4316ff77518a363e89e624c9b495ec5c30b295a4'],
        'bilecik-plise-perde' => ['8eec6511fde0eeb0999f89f4a9fa52af86260f47'],
        'mus-plise-perde' => ['f63634f4664b5686042980c817083d6e82df708a'],
        'gaziantep-plise-perde' => ['0486f9e6d9f65a594c33e70826ba93c97ac38d99'],
    ];

    public function up(): void
    {
        /** @var array{regions: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('seeders/data/service-regions.json')), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data): void {
            foreach ($data['regions'] as $row) {
                if (isset(self::EARLIER_FIRST_PARAGRAPH[(string) $row['slug']])) {
                    $this->rewrite($row, self::EARLIER_FIRST_PARAGRAPH[(string) $row['slug']]);
                }
            }
        });

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $earlierHashes
     */
    private function rewrite(array $row, array $earlierHashes): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', $row['slug'])->value('page_id');
        $current = $pageId === null ? null : DB::table('page_translations')->where('page_id', $pageId)->where('locale', 'tr')->first(['id', 'content_blocks']);

        if ($current === null) {
            return;
        }

        $stored = $this->firstParagraphHash((array) (json_decode((string) $current->content_blocks, true)['blocks'] ?? []));

        if (! in_array($stored, $earlierHashes, true) && $stored !== $this->firstParagraphHash((array) $row['blocks'])) {
            return;
        }

        DB::table('page_translations')->where('id', $current->id)->update([
            'summary' => $row['summary'],
            'content_blocks' => json_encode(PageBlocks::document((array) $row['blocks']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'content_version' => PageBlocks::VERSION,
            'updated_at' => now(),
        ]);

        DB::table('seo_metadata')->where('page_id', $pageId)->where('locale', 'tr')->update([
            'meta_title' => $row['meta_title'],
            'meta_description' => $row['meta_description'],
            'faq' => json_encode(array_values((array) $row['faq']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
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

    /** Forward only: the page texts are edited in the panel. */
    public function down(): void {}
};
