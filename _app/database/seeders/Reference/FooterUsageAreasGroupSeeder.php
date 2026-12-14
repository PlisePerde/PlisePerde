<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The fourth footer group, "Kullanım Alanları": the usage areas page and eleven of its place pages.
 */
final class FooterUsageAreasGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Kullanım Alanları', 'en' => 'Where to Use', 'de' => 'Einsatzbereiche', 'fr' => 'Espaces d’utilisation', 'nl' => 'Toepassingsgebieden'];
    }

    protected function hubSlug(): string
    {
        return 'plise-perde-kullanim-alanlari';
    }

    protected function entries(): array
    {
        return ['cam-balkon-icin-plise-perde', 'mutfak-plise-perde', 'tavan-penceresi-plise-perde', 'salon-plise-perde', 'yatak-odasi-plise-perde', 'ofis-plise-perde', 'isi-yalitimli-plise-perde'];
    }
}
