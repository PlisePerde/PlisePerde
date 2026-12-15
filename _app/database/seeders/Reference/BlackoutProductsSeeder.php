<?php

declare(strict_types=1);

namespace Database\Seeders\Reference;

/**
 * The five colour products of the category "Blackout Plise Perde", in the owner's order: white, light grey, grey, brown, anthracite
 * (13.12.2026), with the colour "Açık Gri" and the series "Blackout Plise Perde" (`data/blackout-products/products.json`).
 */
final class BlackoutProductsSeeder extends ColourProductsSeeder
{
    /** Price of one square metre in kuruş (owner, 13.12.2026: 1.880 TL). */
    private const int PRICE_MINOR = 188000;

    protected function dataFile(): string
    {
        return 'blackout-products/products.json';
    }

    protected function categorySlug(): string
    {
        return 'blackout-plise-perde';
    }

    protected function priceMinor(): int
    {
        return self::PRICE_MINOR;
    }
}
