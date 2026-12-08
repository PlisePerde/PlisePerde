<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * The one rule for a decimal number an admin types into a text field (TRK-12, ADR-0147): the comma is the decimal separator.
 * A single dot is also read as a decimal point ("2.5"), except when exactly three digits follow it ("1.255"), which a Turkish
 * reader takes for a thousands separator; that text is refused instead of silently read as 1,255. Both separators, two dots or
 * a grouped thousand ("1.255,5") are refused too.
 */
final class TypedDecimal
{
    /**
     * @return string|null "whole" or "whole.fraction" with a dot, ready for integer maths; null when absent or ambiguous
     */
    public static function normalise(string $text): ?string
    {
        $text = trim($text);

        if (preg_match('/^\d+(?:,\d+)?$/', $text) === 1) {
            return str_replace(',', '.', $text);
        }

        return preg_match('/^\d+\.\d+$/', $text) === 1 && preg_match('/\.\d{3}$/', $text) !== 1 ? $text : null;
    }

    /**
     * Whether the text is a plain machine number from a program (an API), where the dot is always the decimal point.
     */
    public static function fromMachine(string $text): ?string
    {
        $text = trim($text);

        return preg_match('/^\d+(?:\.\d+)?$/', $text) === 1 ? $text : null;
    }
}
