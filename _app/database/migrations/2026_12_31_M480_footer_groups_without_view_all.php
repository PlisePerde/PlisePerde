<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The footer groups lose their last "Tümünü Görüntüle" link in every language (13.12.2026): the group heading already leads to the
 * same page. Only links written with exactly these words go; a link the editor renamed stays. Nothing to undo: the links are added
 * again in the menu screen of the panel.
 */
return new class extends Migration
{
    private const array LABELS = ['tr' => 'Tümünü Görüntüle', 'en' => 'View All', 'de' => 'Alle ansehen', 'fr' => 'Tout voir', 'nl' => 'Alles bekijken'];

    public function up(): void
    {
        foreach (self::LABELS as $locale => $label) {
            $menus = DB::table('menus')->where('location_key', 'footer_primary')->where('locale', $locale)->pluck('id');

            DB::table('menu_items')->whereIn('menu_id', $menus)->whereNotNull('parent_id')->where('label', $label)->delete();
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
