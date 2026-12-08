<?php

declare(strict_types=1);

namespace App\Services\Orders;

use Illuminate\Support\Str;

/**
 * The one place that knows the shape of an order number (Q-61, SCO-16): PREFIX-YEAR-SEQUENCE, e.g. PP-2026-105458 (no zero padding, no upper bound on the sequence beyond the column), and the
 * legacy 8-character random code (RKN9VJGH) that orders placed before 27.11.2026 keep. Input from people is tolerant of case and
 * of dashes, spaces, dots and underscores.
 */
final readonly class OrderNumberFormat
{
    public const int PREFIX_MIN_LENGTH = 2;

    public const int PREFIX_MAX_LENGTH = 6;

    /** Width of `orders.order_number`; a number that would not fit is refused instead of being cut (SCO-16). */
    public const int MAX_LENGTH = 20;

    public const int SEQUENCE_MAX_DIGITS = 12;

    /** Without separators the year must look like a year so a digit-ending prefix is not mistaken for the year (SPR-34). */
    private const string UNSEPARATED_YEAR = '20\d{2}';

    private const string LEGACY_PATTERN = '/^[2-9A-HJ-NP-Z]{8}$/';

    private const string SEPARATORS = '/[\s\-_.]+/';

    private function prefixPattern(): string
    {
        return '[A-Z0-9]{'.self::PREFIX_MIN_LENGTH.','.self::PREFIX_MAX_LENGTH.'}';
    }

    public function isValidPrefix(string $prefix): bool
    {
        return preg_match('/^'.$this->prefixPattern().'$/', $prefix) === 1;
    }

    public function compose(string $prefix, int $year, int $sequence): string
    {
        return $prefix.'-'.$year.'-'.$sequence;
    }

    /**
     * The stored form of what a person typed, or null when it is neither a current nor a legacy number.
     */
    public function normalize(string $input): ?string
    {
        $parts = preg_split(self::SEPARATORS, Str::upper(trim($input)), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) === 3) {
            return $this->fromParts($parts[0], $parts[1], $parts[2]);
        }

        if (count($parts) !== 1) {
            return null;
        }

        if (preg_match(self::LEGACY_PATTERN, $parts[0]) === 1) {
            return $parts[0];
        }

        $sequence = '\d{1,'.self::SEQUENCE_MAX_DIGITS.'}';

        if (preg_match('/^('.$this->prefixPattern().'?)('.self::UNSEPARATED_YEAR.')('.$sequence.')$/', $parts[0], $found) === 1) {
            return $this->fromParts($found[1], $found[2], $found[3]);
        }

        return null;
    }

    /**
     * What an admin search box should match: the stored form when the text is a whole number, otherwise the text as typed.
     */
    public function searchTerm(string $input): string
    {
        return $this->normalize($input) ?? Str::upper(trim($input));
    }

    private function fromParts(string $prefix, string $year, string $sequence): ?string
    {
        if (! $this->isValidPrefix($prefix) || preg_match('/^\d{4}$/', $year) !== 1 || preg_match('/^\d{1,'.self::SEQUENCE_MAX_DIGITS.'}$/', $sequence) !== 1) {
            return null;
        }

        $number = $this->compose($prefix, (int) $year, (int) $sequence);

        return strlen($number) <= self::MAX_LENGTH ? $number : null;
    }
}
