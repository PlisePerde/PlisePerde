<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The blog shelf on the home page (user request 16.12.2026, spec 093 design.md "Okuma Rafı"): every language of the home page that is
 * built from blocks gets the newest posts right under the reviews section (at the end when there is none), as many as the block holds,
 * so the shelf has something to scroll. Its words are the blog page's own, so nothing new is written. A language that already has a
 * blog block is left as it is.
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
            $types = array_column($blocks, 'type');

            if ($blocks === [] || in_array('blog', $types, true)) {
                continue;
            }

            $after = array_search('store_reviews', $types, true);
            array_splice($blocks, $after === false ? count($blocks) : $after + 1, 0, HomeBlocks::document([['type' => 'blog', 'count' => HomeBlocks::MAX_BLOG_ITEMS]])['blocks']);
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may remove the shelf in the panel. */
    public function down(): void {}
};
