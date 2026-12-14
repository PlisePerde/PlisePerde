<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The footer groups "Sistemlerimiz", "Kullanım Alanları" and "Karşılaştırmalar" keep seven links each (14.12.2026, owner's list); the other
 * pages are no longer linked from the footer, in every language (a page is one `page_id` in all of them). The pages themselves stay online and in the
 * site map. Nothing to undo: the links are added again in the menu screen of the panel.
 */
return new class extends Migration
{
    private const array REMOVED_PAGES = [
        'oval-plise-perde', 'cift-cam-arasi-plise-perde',
        'ucgen-ve-trapez-pencere-plise-perde', 'cocuk-odasi-plise-perde', 'genc-odasi-plise-perde', 'calisma-odasi-plise-perde',
        'plise-perde-vs-fon-perde', 'plise-perde-vs-tul-perde', 'plise-perde-vs-karartma-perde', 'plise-perde-vs-kruvaze-perde', 'plise-perde-vs-dikey-perde',
        'plise-perde-vs-screen-perde', 'plise-perde-vs-japon-perde', 'plise-perde-vs-silhouette-perde', 'plise-perde-vs-sineklik', 'plise-perde-vs-plise-sineklik',
    ];

    public function up(): void
    {
        $pages = DB::table('slugs')->where('locale', 'tr')->whereIn('slug', self::REMOVED_PAGES)->pluck('page_id');
        $menus = DB::table('menus')->where('location_key', 'footer_primary')->pluck('id');

        DB::table('menu_items')->whereIn('menu_id', $menus)->whereNotNull('parent_id')->whereIn('page_id', $pages)->delete();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the footer menus are edited again in the panel. */
    public function down(): void {}
};
