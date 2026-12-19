<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The video page (ADR-0850) was linked from nowhere on the site. It joins the footer group of the information pages (the group that holds the
 * prices page) in every language, written with the title of its page. A link that is already there is not added again; the links are edited
 * in the menu screen of the panel afterwards, so there is nothing to undo.
 */
return new class extends Migration
{
    private const string VIDEO_SLUG = 'plise-perde-video';

    private const string SIBLING_SLUG = 'plise-perde-fiyatlari';

    public function up(): void
    {
        $videoId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::VIDEO_SLUG)->value('page_id');
        $siblingId = DB::table('slugs')->where('locale', 'tr')->where('slug', self::SIBLING_SLUG)->value('page_id');

        if ($videoId === null || $siblingId === null) {
            return;
        }

        foreach (DB::table('menus')->where('location_key', 'footer_primary')->get(['id', 'locale']) as $menu) {
            $parentId = DB::table('menu_items')->where('menu_id', $menu->id)->where('page_id', $siblingId)->value('parent_id');
            $title = DB::table('page_translations')->where('page_id', $videoId)->where('locale', $menu->locale)->value('title');

            if ($parentId === null || ! is_string($title) || $title === '' || DB::table('menu_items')->where('parent_id', $parentId)->where('page_id', $videoId)->exists()) {
                continue;
            }

            DB::table('menu_items')->insert([
                'menu_id' => $menu->id, 'parent_id' => $parentId, 'label' => mb_substr($title, 0, 100), 'link_kind' => 'page', 'page_id' => $videoId,
                'opens_new_tab' => false, 'sort_order' => (int) DB::table('menu_items')->where('parent_id', $parentId)->max('sort_order') + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the footer menus are edited again in the panel. */
    public function down(): void {}
};
