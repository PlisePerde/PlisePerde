<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeBlocks;
use App\Services\Content\HomeFabricFinder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The gallery strip on the home page (spec 095, 16.12.2026): every language of the home page that is built from blocks gets the strip
 * after the fabric finder (after the products when there is no finder), with the first three photos of each gallery group. Its words
 * are the gallery page's own, so nothing new is written. A language that already has the strip is left as it is.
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

            if ($blocks === [] || in_array('gallery', $types, true)) {
                continue;
            }

            $after = array_search(HomeFabricFinder::TYPE, $types, true);
            $after = $after === false ? array_search('products', $types, true) : $after;
            array_splice($blocks, $after === false ? count($blocks) : $after + 1, 0, HomeBlocks::document([['type' => 'gallery']])['blocks']);
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may remove the strip in the panel. */
    public function down(): void {}
};
