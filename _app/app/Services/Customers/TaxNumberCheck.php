<?php

declare(strict_types=1);

namespace App\Services\Customers;

/**
 * Whether a Turkish tax number (10 digits) or identity number (11 digits) carries the right check digits. It only says that
 * the number is well formed; it does not say that it exists or belongs to the applicant.
 */
final class TaxNumberCheck
{
    public const string VALID = 'valid';

    public const string INVALID = 'invalid';

    /** Letters mean a number of another country, which is not checked here. */
    public const string UNCHECKED = 'unchecked';

    private const int TAX_NUMBER_DIGITS = 10;

    private const int IDENTITY_NUMBER_DIGITS = 11;

    public static function of(string $number): string
    {
        $number = (string) preg_replace('/[\s.\-\/]/', '', $number);

        if (preg_match('/^\d+$/', $number) !== 1) {
            return self::UNCHECKED;
        }

        $digits = array_map(intval(...), str_split($number));

        return match (count($digits)) {
            self::TAX_NUMBER_DIGITS => self::taxNumber($digits) ? self::VALID : self::INVALID,
            self::IDENTITY_NUMBER_DIGITS => self::identityNumber($digits) ? self::VALID : self::INVALID,
            default => self::INVALID,
        };
    }

    /**
     * @param  list<int>  $digits
     */
    private static function taxNumber(array $digits): bool
    {
        $sum = 0;

        for ($index = 0; $index < 9; $index++) {
            $shifted = ($digits[$index] + 9 - $index) % 10;
            $weighted = ($shifted * (2 ** (9 - $index))) % 9;
            $sum += $shifted !== 0 && $weighted === 0 ? 9 : $weighted;
        }

        return (10 - $sum % 10) % 10 === $digits[9];
    }

    /**
     * @param  list<int>  $digits
     */
    private static function identityNumber(array $digits): bool
    {
        if ($digits[0] === 0) {
            return false;
        }

        $odd = $digits[0] + $digits[2] + $digits[4] + $digits[6] + $digits[8];
        $even = $digits[1] + $digits[3] + $digits[5] + $digits[7];

        return (($odd * 7 - $even) % 10 + 10) % 10 === $digits[9] && array_sum(array_slice($digits, 0, 10)) % 10 === $digits[10];
    }
}
