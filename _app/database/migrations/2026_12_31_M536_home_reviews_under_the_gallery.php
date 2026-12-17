<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The reviews section of the home page moves to right under the gallery strip (user request 16.12.2026, spec 087 design.md "İki Ses"),
 * in every language of the home page that is built from blocks. A language without the strip or without the reviews, or whose reviews
 * already follow the strip, is left as it is; the block itself is moved unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        $pageId = Page::query()->where('kind', Page::KIND_HOME)->value('id');

        if ($pageId === null) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);
            $blocks = is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [];
            $reviews = array_search('store_reviews', array_column($blocks, 'type'), true);

            if ($reviews === false || ! in_array('gallery', array_column($blocks, 'type'), true)) {
                continue;
            }

            $moved = array_splice($blocks, $reviews, 1);
            $gallery = array_search('gallery', array_column($blocks, 'type'), true);

            if ($gallery === $reviews - 1) {
                continue;
            }

            array_splice($blocks, $gallery + 1, 0, $moved);
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may move the section in the panel. */
    public function down(): void {}
};
