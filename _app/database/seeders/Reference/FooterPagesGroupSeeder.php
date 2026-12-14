<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The eleventh footer group, "Sayfalar": seven content pages about the product. The heading is plain text.
 */
final class FooterPagesGroupSeeder extends FooterPageGroupSeeder
{
    protected function headings(): array
    {
        return ['tr' => 'Sayfalar', 'en' => 'Pages', 'de' => 'Seiten', 'fr' => 'Pages', 'nl' => 'Pagina’s'];
    }

    protected function hubSlug(): ?string
    {
        return null;
    }

    protected function entries(): array
    {
        return ['plise-perde-ozellikleri', 'plise-perde-fiyat-hesaplama', 'plise-perde-fiyatlari', 'plise-perde-renkleri', 'plise-perde-cesitleri', 'plise-perde-modelleri', 'plise-perde-kullanici-yorumlari'];
    }

    protected function position(): int
    {
        return 10;
    }
}
