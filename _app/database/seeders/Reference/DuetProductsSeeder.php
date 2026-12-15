<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The four colour products of the category "Düet Plise Perde", in the owner's order: white, cream, grey, anthracite (15.12.2026), in
 * the series "Düet Perde" (`data/duet-products/products.json`).
 */
final class DuetProductsSeeder extends ColourProductsSeeder
{
    /** Price of one square metre in kuruş (owner, 15.12.2026: 2.890 TL). */
    private const int PRICE_MINOR = 289000;

    protected function dataFile(): string
    {
        return 'duet-products/products.json';
    }

    protected function categorySlug(): string
    {
        return 'duet-plise-perde';
    }

    protected function priceMinor(): int
    {
        return self::PRICE_MINOR;
    }
}
