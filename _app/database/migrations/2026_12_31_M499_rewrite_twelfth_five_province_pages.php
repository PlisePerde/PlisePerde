<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\PageBlocks;
use App\Services\Content\RichText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The Corum, Balikesir, Adiyaman, Antalya and Kutahya province pages are rewritten (14.12.2026, the twelfth local-originality pass after M498); the text about
 * the town's industries and claims that cannot be checked are gone, the sentences they shared with other province pages are new. The text is in
 * `database/seeders/data/service-regions.json`. A page is rewritten only while its first paragraph is still the one
 * the earlier seed wrote or the new one, so a text an editor changed in the panel is kept; a repeat is harmless. Nothing to undo.
 */
return new class extends Migration
{
    /** @var array<string, list<string>> slug => sha1 of the plain first paragraph the earlier seed wrote (as seeded and as stored with its entities) */
    private const array EARLIER_FIRST_PARAGRAPH = [
        'corum-plise-perde' => ['9f6f6f8806ff84dff865e4de1c347f2d4970b894'],
        'balikesir-plise-perde' => ['8450a97292c396fad0b864d79ea0361da44e0e47'],
        'adiyaman-plise-perde' => ['b233c5719ca6eae3951f6f3d0d887965b7cd6e21'],
        'antalya-plise-perde' => ['6b2b23b5fc174019c3f05365afb1fcc643f769ba'],
        'kutahya-plise-perde' => ['9ca71c52d70e02dc65ab104c38a0a54b025b8db6'],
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
