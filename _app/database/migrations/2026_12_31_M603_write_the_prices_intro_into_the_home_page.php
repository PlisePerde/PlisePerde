<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use App\Services\Content\HomeBlocks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The sentence beside the prices heading of the home page is an editable field from now on (spec 111); the panel dropped it before. The
 * sentence the site shows is written into the empty field, so the panel opens with the words a visitor reads.
 */
return new class extends Migration
{
    public function up(): void
    {
        $pages = DB::table('pages')->where('kind', 'home')->pluck('id');

        foreach (DB::table('page_translations')->whereIn('page_id', $pages)->get(['id', 'locale', 'content_blocks']) as $row) {
            $document = json_decode((string) $row->content_blocks, true);

            if (! is_array($document) || ! is_array($document['blocks'] ?? null)) {
                continue;
            }

            foreach ($document['blocks'] as &$block) {
                if ($block['type'] === 'products' && ($block['source'] ?? null) === HomeBlocks::SOURCE_CATEGORY_TABS && ($block['intro'] ?? '') === '') {
                    $block['intro'] = (string) __('store.home.new_description', [], (string) $row->locale);
                }
            }

            unset($block);
            DB::table('page_translations')->where('id', $row->id)->update(['content_blocks' => json_encode($document, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the words on the site do not change. */
    public function down(): void {}
};
