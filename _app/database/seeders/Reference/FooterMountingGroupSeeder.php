<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The third footer group, "Montaj Türleri": the mounting page and the seven mounting type pages.
 */
final class FooterMountingGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Montaj Türleri', 'en' => 'Mounting Types', 'de' => 'Montagearten', 'fr' => 'Types de pose', 'nl' => 'Montagetypes'];
    }

    protected function hubSlug(): string
    {
        return 'plise-perde-montaji';
    }

    protected function entries(): array
    {
        return ['vidali-plise-perde', 'yapiskanli-plise-perde', 'kancali-plise-perde', 'portrayli-plise-perde', 'braketli-plise-perde', 'miknatisli-plise-perde', 'motorlu-plise-perde'];
    }
}
