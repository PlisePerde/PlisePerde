<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Three Turkish footer links lose the words in brackets or the second noun (13.12.2026): the link text only; the pages keep their titles.
 * A label the editor has already changed is left alone. Nothing to undo: the labels are edited in the menu screen of the panel.
 */
return new class extends Migration
{
    private const array LABELS = [
        'Plise Perde vs Japon (Panel) Perde' => 'Plise Perde vs Japon Perde',
        'Plise Perde vs Honeycomb (Petek) Perde' => 'Plise Perde vs Honeycomb Perde',
        'Üçgen ve Trapez Pencere Plise Perde' => 'Üçgen Pencere Plise Perde',
    ];

    public function up(): void
    {
        $menus = DB::table('menus')->where('location_key', 'footer_primary')->where('locale', 'tr')->pluck('id');

        foreach (self::LABELS as $old => $new) {
            DB::table('menu_items')->whereIn('menu_id', $menus)->where('label', $old)->update(['label' => $new, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
