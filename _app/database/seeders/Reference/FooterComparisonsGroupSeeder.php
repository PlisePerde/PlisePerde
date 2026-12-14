<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The fifth footer group, "Karşılaştırmalar": the comparisons page and the seventeen comparison pages.
 */
final class FooterComparisonsGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Karşılaştırmalar', 'en' => 'Comparisons', 'de' => 'Vergleiche', 'fr' => 'Comparatifs', 'nl' => 'Vergelijkingen'];
    }

    protected function hubSlug(): string
    {
        return 'karsilastirmalar';
    }

    protected function entries(): array
    {
        return ['plise-perde-vs-jaluzi-perde', 'plise-perde-vs-rustik-perde', 'plise-perde-vs-stor-perde', 'plise-perde-vs-zebra-perde', 'plise-perde-vs-zip-perde', 'plise-perde-vs-honeycomb-perde', 'plise-perde-vs-duet-perde'];
    }
}
