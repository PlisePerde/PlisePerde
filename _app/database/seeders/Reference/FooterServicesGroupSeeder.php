<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The sixth footer group, "Hizmetlerimiz": the services page and its five service pages.
 */
class FooterServicesGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Hizmetlerimiz', 'en' => 'Our Services', 'de' => 'Unsere Leistungen', 'fr' => 'Nos services', 'nl' => 'Onze diensten'];
    }

    protected function hubSlug(): string
    {
        return 'hizmetlerimiz';
    }

    protected function entries(): array
    {
        return ['ucretsiz-kumas-numuneleri', 'kesif', 'olcu-alma-destegi', 'montaj', 'plise-perde-projesi'];
    }

    protected function position(): int
    {
        return 5;
    }
}
