<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\FabricFinderDefaults;
use App\Services\Content\HomeBlocks;
use App\Services\Content\HomeFabricFinder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The fabric finder block on the home page (spec 094, 14.12.2026): every language of the home page that is built from blocks gets
 * the finder after its products, with the words and categories of FabricFinderDefaults. A language that already has a finder, has
 * no words for it, or lacks one of the categories is left as it is; nothing else on the page changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $pageId = Page::query()->where('kind', Page::KIND_HOME)->value('id');

        if ($pageId === null) {
            return;
        }

        $defaults = app(FabricFinderDefaults::class);

        foreach (DB::table('page_translations')->where('page_id', $pageId)->get(['id', 'locale', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);
            $blocks = is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [];
            $finder = $blocks === [] ? null : $defaults->block($row->locale);

            if ($finder === null || in_array(HomeFabricFinder::TYPE, array_column($blocks, 'type'), true)) {
                continue;
            }

            $normalised = HomeBlocks::document([$finder])['blocks'];

            if ($normalised === []) {
                continue;
            }

            $position = array_search('products', array_column($blocks, 'type'), true);
            array_splice($blocks, $position === false ? count($blocks) : $position + 1, 0, $normalised);
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $blocks] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may remove the block in the panel. */
    public function down(): void {}
};
