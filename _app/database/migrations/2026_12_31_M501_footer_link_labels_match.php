<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Footer link names that read differently for one thing (14.12.2026, owner's audit): the appointment and dealership links carry the names
 * of the footer buttons, the reviews link starts like the others of its group, and the duo and honeycomb comparisons call the product by
 * the name its category has. A label the editor changed is left alone: only the old default text is replaced.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> locale => old label => new label */
    private const array LABELS = [
        'tr' => [
            'Plise Perde vs Duet Perde' => 'Plise Perde vs Düet Perde',
            'Plise Perde vs Honeycomb Perde' => 'Plise Perde vs Petekli Perde',
            'Plise Perde Bayilik' => 'Bayilik',
            'Ölçüm ve Randevu Talebi' => 'Randevu Talebi',
            'Müşteri Yorumları' => 'Plise Perde Yorumları',
        ],
        'en' => [
            'Pleated Blind Dealership' => 'Dealership',
            'Measurement and Appointment Request' => 'Appointment Request',
            'Customer Reviews' => 'Pleated Blind Reviews',
        ],
        'de' => [
            'Plissee vs. Duette-Plissee' => 'Plissee vs. Duo-Plissee',
            'Plissee-Partnerprogramm' => 'Händler werden',
            'Aufmaß- und Terminanfrage' => 'Terminanfrage',
            'Kundenbewertungen' => 'Plissee-Bewertungen',
        ],
        'fr' => [
            "Store plissé vs Store plissé nid d'abeille" => 'Store plissé vs Store plissé nid d’abeille',
            'Concession de stores plissés' => 'Devenir revendeur',
            'Demande de prise de mesures et de rendez-vous' => 'Demande de rendez-vous',
            'Avis clients' => 'Avis sur les stores plissés',
        ],
        'nl' => [
            'Plisségordijn vs. Duette-plissé' => 'Plisségordijn vs. Duo-plissé',
            'Plissé-dealerschap' => 'Dealerschap',
            'Inmeten of afspraak aanvragen' => 'Afspraak aanvragen',
            'Klantbeoordelingen' => 'Plissé-beoordelingen',
        ],
    ];

    public function up(): void
    {
        $menus = DB::table('menus')->where('location_key', 'footer_primary')->get(['id', 'locale']);

        foreach ($menus as $menu) {
            foreach (self::LABELS[$menu->locale] ?? [] as $old => $new) {
                DB::table('menu_items')->where('menu_id', $menu->id)->whereNotNull('parent_id')->where('label', $old)->update(['label' => $new, 'updated_at' => now()]);
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the footer menus are edited again in the panel. */
    public function down(): void {}
};
