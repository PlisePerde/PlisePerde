<?php

declare(strict_types=1);

namespace App\Services\Localization;

/**
 * Hundredths (kuruş, basis points) written as and read from a two-decimal text, with exact integer maths so no float ever reaches
 * the database (ADR-0009, DBC-10). The scale is fixed at two decimals: every currency the shop sells in has exponent 2 (ADR-0163).
 */
final class MinorUnits
{
    /** Hundredths per whole unit: a price in lira, or a percent in basis points. */
    private const string HUNDRED = '100';

    /** parse() is more forgiving than a form rule (a spreadsheet may hold "0.005"): it keeps four decimals and rounds half up to hundredths. */
    private const string PARSE_PATTERN = '/^\d{1,15}(\.\d{1,4})?$/';

    private const int PARSE_SCALE = 4;

    /** What an admin may type: "1250", "1250,5", "1.250,00" (Turkish grouping) or "1,250.00" (English grouping). */
    public const string INPUT_RULE_PATTERN = '/^(\d{1,12}([.,]\d{1,2})?|\d{1,3}(\.\d{3})+(,\d{1,2})?|\d{1,3}(,\d{3})+(\.\d{1,2})?)$/';

    private const string TURKISH_GROUPED = '/^[1-9]\d{0,2}(\.\d{3})+(,\d{1,2})?$/';

    private const string ENGLISH_GROUPED = '/^[1-9]\d{0,2}(,\d{3})+(\.\d{1,2})?$/';

    private const string HALF_UP = '0.5';

    public static function format(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $absolute = abs($minor);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * An amount as admin tables and exports write it (TRK-33): `100.00 TRY`.
     */
    public static function withCurrency(int $minor, string $currencyCode): string
    {
        return self::format($minor).' '.$currencyCode;
    }

    /**
     * Parses "19.99", "19,99" or a grouped "1.250,00" / "1,250.00" into hundredths; anything else (exponents, signs, junk) is 0.
     */
    public static function parse(string $value): int
    {
        $number = self::withoutGrouping(trim($value));

        if (preg_match(self::PARSE_PATTERN, $number) !== 1 || ! is_numeric($number)) {
            return 0;
        }

        return (int) bcadd(bcmul($number, self::HUNDRED, self::PARSE_SCALE), self::HALF_UP, 0);
    }

    /**
     * Like parse(), keeping a leading minus.
     */
    public static function parseSigned(string $value): int
    {
        $trimmed = trim($value);

        return str_starts_with($trimmed, '-') ? -self::parse(substr($trimmed, 1)) : self::parse($trimmed);
    }

    private static function withoutGrouping(string $value): string
    {
        if (preg_match(self::TURKISH_GROUPED, $value) === 1) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }

        if (preg_match(self::ENGLISH_GROUPED, $value) === 1) {
            return str_replace(',', '', $value);
        }

        return str_replace(',', '.', $value);
    }
}
