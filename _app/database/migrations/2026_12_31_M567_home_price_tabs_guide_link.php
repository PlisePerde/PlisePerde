<?php

declare(strict_types=1);

use App\Models\Page;
use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The price tabs of the home page (user request 18.12.2026): in every language built from blocks, the category tabs block links
 * the left end of each tab's line to the Plise Perde Modelleri page, at that category's section. A block that already has a page,
 * or a site without that page, is left as it is; the editor changes it under Home Page › Products.
 */
return new class extends Migration
{
    private const string MODELS_SLUG = 'plise-perde-modelleri';

    public function up(): void
    {
        $homeId = Page::query()->where('kind', Page::KIND_HOME)->value('id');
        $modelsId = DB::table('slugs')->where('slug', self::MODELS_SLUG)->whereNotNull('page_id')->value('page_id');
        $modelsPublicId = $modelsId === null ? null : Page::query()->whereKey($modelsId)->value('public_id');

        if ($homeId === null || ! is_string($modelsPublicId)) {
            return;
        }

        foreach (DB::table('page_translations')->where('page_id', $homeId)->get(['id', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);
            $blocks = is_array($document['blocks'] ?? null) ? array_values($document['blocks']) : [];
            $changed = false;

            foreach ($blocks as $index => $block) {
                if (is_array($block) && ($block['type'] ?? null) === 'products' && ($block['source'] ?? null) === HomeBlocks::SOURCE_CATEGORY_TABS && ! isset($block['link_page_id'])) {
                    $blocks[$index]['link_page_id'] = $modelsPublicId;
                    $changed = true;
                }
            }

            if ($changed) {
                $normalised = HomeBlocks::document($blocks)['blocks'];
                DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode(['blocks' => $normalised] + $document, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the editor may change or clear the page in the panel. */
    public function down(): void {}
};
