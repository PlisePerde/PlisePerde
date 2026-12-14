<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The second footer group, "Sistemlerimiz": the systems page and seven system pages.
 */
final class FooterSystemsGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Sistemlerimiz', 'en' => 'Our Systems', 'de' => 'Unsere Systeme', 'fr' => 'Nos systèmes', 'nl' => 'Onze systemen'];
    }

    protected function hubSlug(): string
    {
        return 'plise-perde-sistemleri';
    }

    protected function entries(): array
    {
        return ['yatay-plise-perde', 'dikey-plise-perde', 'tavan-plise-perde', 'kasali-plise-perde', 'ucgen-plise-perde', 'egimli-plise-perde', 'yuvarlak-plise-perde'];
    }
}
