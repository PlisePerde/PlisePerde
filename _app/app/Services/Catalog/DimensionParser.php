<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Settings\CatalogSettings;
use App\ValueObjects\Dimensions;

/**
 * Parses a centimetre text typed by a customer into integer millimetres (SHB-04, SHB-05). Comma and dot both work as
 * the decimal separator, at most one is allowed and no thousands separator is recognised ("1.205" is 1,205 cm).
 */
final readonly class DimensionParser
{
    public function __construct(private CatalogSettings $settings) {}

    public function toMillimetres(string $text): ?int
    {
        $text = trim($text);

        if ($text === '' || preg_match('/^\d{1,'.config()->integer('listing.max_digits').'}([.,]\d+)?$/', $text) !== 1) {
            return null;
        }

        $normalised = str_replace(',', '.', $text);
        [$whole, $fraction] = array_pad(explode('.', $normalised, 2), 2, '');

        // A millimetre is the smallest stored unit, so one decimal of a centimetre is the most that can be kept.
        if (strlen($fraction) > min($this->settings->dimension_input_decimals, 1)) {
            return null;
        }

        $millimetres = (int) $whole * Dimensions::MM_PER_CM;

        if ($fraction !== '') {
            $millimetres += (int) $fraction;
        }

        return $millimetres;
    }

    /**
     * Millimetres back to the centimetre text shown on screen ("1205" → "120,5").
     */
    public function toCentimetreText(int $millimetres, string $decimalSeparator = ','): string
    {
        $whole = intdiv($millimetres, Dimensions::MM_PER_CM);
        $remainder = $millimetres % Dimensions::MM_PER_CM;

        return $remainder === 0 ? (string) $whole : $whole.$decimalSeparator.$remainder;
    }
}
