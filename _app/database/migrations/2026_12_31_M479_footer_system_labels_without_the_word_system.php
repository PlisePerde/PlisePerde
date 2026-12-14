<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The nine links of the footer group "Sistemlerimiz" lose the word "system" in every language (13.12.2026), and the window link "Üçgen ve
 * Trapez Pencere" loses its second noun in the other languages the way the Turkish one did (M478): a change made in Turkish is made in
 * every language (ADR 0804). The link text only; the pages keep their titles. A label the editor has already changed is left alone.
 * Nothing to undo: the labels are edited in the menu screen of the panel.
 */
return new class extends Migration
{
    private const array LABELS = [
        'tr' => [
            'Yatay Plise Perde Sistemi' => 'Yatay Plise Perde',
            'Dikey Plise Perde Sistemi' => 'Dikey Plise Perde',
            'Tavan Plise Perde Sistemi' => 'Tavan Plise Perde',
            'Kasalı Plise Perde Sistemi' => 'Kasalı Plise Perde',
            'Üçgen Plise Perde Sistemi' => 'Üçgen Plise Perde',
            'Eğimli Plise Perde Sistemi' => 'Eğimli Plise Perde',
            'Yuvarlak Plise Perde Sistemi' => 'Yuvarlak Plise Perde',
            'Oval Plise Perde Sistemi' => 'Oval Plise Perde',
            'Çift Cam Arası Plise Perde Sistemi' => 'Çift Cam Arası Plise Perde',
        ],
        'en' => [
            'Horizontal Pleated Blind System' => 'Horizontal Pleated Blind',
            'Vertical Pleated Blind System' => 'Vertical Pleated Blind',
            'Ceiling Pleated Blind System' => 'Ceiling Pleated Blind',
            'Cased Pleated Blind System' => 'Cased Pleated Blind',
            'Triangular Pleated Blind System' => 'Triangular Pleated Blind',
            'Sloped Pleated Blind System' => 'Sloped Pleated Blind',
            'Round Pleated Blind System' => 'Round Pleated Blind',
            'Oval Pleated Blind System' => 'Oval Pleated Blind',
            'Between-Glass Pleated Blind System' => 'Between-Glass Pleated Blind',
            'Pleated Blind for Triangular and Trapezoid Window' => 'Pleated Blind for Triangular Window',
        ],
        'de' => [
            'Horizontales Plissee-System' => 'Horizontales Plissee',
            'Vertikales Plissee-System' => 'Vertikales Plissee',
            'Deckenplissee-System' => 'Deckenplissee',
            'Kassettenplissee-System' => 'Kassettenplissee',
            'Dreiecksplissee-System' => 'Dreiecksplissee',
            'Schrägplissee-System' => 'Schrägplissee',
            'Rundplissee-System' => 'Rundplissee',
            'Ovalplissee-System' => 'Ovalplissee',
            'Zwischenverglasungsplissee-System' => 'Zwischenverglasungsplissee',
            'Plissee für Dreieck- und Trapezfenster' => 'Plissee für Dreieckfenster',
        ],
        'fr' => [
            'Système de store plissé horizontal' => 'Store plissé horizontal',
            'Système de store plissé vertical' => 'Store plissé vertical',
            'Système de store plissé de plafond' => 'Store plissé de plafond',
            'Système de store plissé en caisson' => 'Store plissé en caisson',
            'Système de store plissé triangulaire' => 'Store plissé triangulaire',
            'Système de store plissé incliné' => 'Store plissé incliné',
            'Système de store plissé rond' => 'Store plissé rond',
            'Système de store plissé ovale' => 'Store plissé ovale',
            'Système de store plissé entre vitrages' => 'Store plissé entre vitrages',
            'Store plissé pour fenêtre triangulaire et trapèze' => 'Store plissé pour fenêtre triangulaire',
        ],
        'nl' => [
            'Horizontaal plisségordijnsysteem' => 'Horizontaal plisségordijn',
            'Verticaal plisségordijnsysteem' => 'Verticaal plisségordijn',
            'Plafondplisségordijnsysteem' => 'Plafondplisségordijn',
            'Driehoekig plisségordijnsysteem' => 'Driehoekig plisségordijn',
            'Schuin plisségordijnsysteem' => 'Schuin plisségordijn',
            'Rond plisségordijnsysteem' => 'Rond plisségordijn',
            'Ovaal plisségordijnsysteem' => 'Ovaal plisségordijn',
            'Plisségordijnsysteem met frame' => 'Plisségordijn met frame',
            'Plisségordijnsysteem tussen het glas' => 'Plisségordijn tussen het glas',
            'Plisségordijn voor Driehoek- en Trapeziumraam' => 'Plisségordijn voor Driehoekraam',
        ],
    ];

    public function up(): void
    {
        foreach (self::LABELS as $locale => $labels) {
            $menus = DB::table('menus')->where('location_key', 'footer_primary')->where('locale', $locale)->pluck('id');

            foreach ($labels as $old => $new) {
                DB::table('menu_items')->whereIn('menu_id', $menus)->where('label', $old)->update(['label' => $new, 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
