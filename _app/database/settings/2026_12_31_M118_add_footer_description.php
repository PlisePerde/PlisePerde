<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * The short description under the logo in the footer (14.12.2026), per language, edited in the panel (General › Brand and Address). It is
 * not the slogan: the slogan also heads the home page and fills search texts, this is a sentence or two about the shop.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.footer_description', [
            'tr' => 'Ölçüye özel plise perde üretimi. Ölçü rehberi, anında fiyat, kargoyla teslim ve evde kurulum.',
            'en' => 'Made-to-measure pleated blinds. Measuring guide, instant price, delivery by parcel and installation at home.',
            'de' => 'Plissees nach Maß. Messanleitung, sofortiger Preis, Lieferung per Paket und Montage zu Hause.',
            'fr' => 'Stores plissés sur mesure. Guide de mesure, prix immédiat, livraison par colis et pose à la maison.',
            'nl' => 'Plisségordijnen op maat. Meetgids, direct de prijs, levering per pakket en montage thuis.',
        ]);
    }

    public function down(): void
    {
        $this->migrator->delete('general.footer_description');
    }
};
