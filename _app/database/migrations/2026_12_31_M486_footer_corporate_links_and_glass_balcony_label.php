<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Footer changes of 14.12.2026 (owner's list): the Turkish link "Cam Balkon" reads "Cam Balkon Plise Perde" like the others of its group (the
 * other languages already name the product), and the group "Kurumsal" gets two more links below the others in every language: the
 * frequently asked questions and the catalogue page, each written with the title of its page. A link that is already there is not added
 * again, and a label the editor changed is left alone. Nothing to undo: the links are edited in the menu screen of the panel.
 */
return new class extends Migration
{
    private const array COMPANY_HEADINGS = ['tr' => 'Kurumsal', 'en' => 'Company', 'de' => 'Unternehmen', 'fr' => 'Entreprise', 'nl' => 'Bedrijf'];

    private const array NEW_PAGES = ['sikca-sorulan-sorular', 'katalog'];

    public function up(): void
    {
        $menus = DB::table('menus')->where('location_key', 'footer_primary')->get(['id', 'locale']);

        foreach ($menus as $menu) {
            if ($menu->locale === 'tr') {
                DB::table('menu_items')->where('menu_id', $menu->id)->whereNotNull('parent_id')->where('label', 'Cam Balkon')->update(['label' => 'Cam Balkon Plise Perde', 'updated_at' => now()]);
            }

            $parent = DB::table('menu_items')->where('menu_id', $menu->id)->whereNull('parent_id')->where('label', self::COMPANY_HEADINGS[$menu->locale] ?? '')->first(['id']);

            if ($parent === null) {
                continue;
            }

            foreach (self::NEW_PAGES as $slug) {
                $pageId = DB::table('slugs')->where('locale', 'tr')->where('slug', $slug)->value('page_id');
                $title = $pageId === null ? null : DB::table('page_translations')->where('page_id', $pageId)->where('locale', $menu->locale)->value('title');

                if (! is_string($title) || $title === '' || DB::table('menu_items')->where('parent_id', $parent->id)->where('page_id', $pageId)->exists()) {
                    continue;
                }

                DB::table('menu_items')->insert([
                    'menu_id' => $menu->id, 'parent_id' => $parent->id, 'label' => mb_substr($title, 0, 100), 'link_kind' => 'page', 'page_id' => $pageId,
                    'opens_new_tab' => false, 'sort_order' => (int) DB::table('menu_items')->where('parent_id', $parent->id)->max('sort_order') + 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the footer menus are edited again in the panel. */
    public function down(): void {}
};
