<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The colour question has one page (spec 107, ADR-0845): the pleated blind catalogue page asked "how do you decide on a colour?" and
 * answered it in three lines, so the catalogue, not the colours page, came up for colour searches. Its section now speaks of the
 * sample alone and sends the reader to the colours page for the chart and the effect of tones, in every language. Each text is
 * replaced only while it still reads as seeded; the pairs live in `database/seeders/data/catalog-colour-section.json`.
 */
return new class extends Migration
{
    private const string SLUG = 'plise-perde-katalog';

    public function up(): void
    {
        $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SLUG)->value('page_id');

        if ($pageId === null) {
            return;
        }

        /** @var array<string, list<array{string, string}>> $pairs */
        $pairs = json_decode((string) file_get_contents(database_path('seeders/data/catalog-colour-section.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($pairs as $locale => $texts) {
            $row = DB::table('page_translations')->where('page_id', $pageId)->where('locale', $locale)->first(['id', 'content_blocks']);
            $document = is_string($row?->content_blocks) ? json_decode($row->content_blocks, true) : null;

            if ($row === null || ! is_array($document) || ! is_array($document['blocks'] ?? null)) {
                continue;
            }

            $map = array_column($texts, 1, 0);
            $changed = false;

            foreach ($document['blocks'] as $index => $block) {
                if (is_array($block) && is_string($block['text'] ?? null) && isset($map[$block['text']])) {
                    $document['blocks'][$index]['text'] = $map[$block['text']];
                    $changed = true;
                }
            }

            if ($changed) {
                DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may change the section on the page's screen. */
    public function down(): void {}
};
