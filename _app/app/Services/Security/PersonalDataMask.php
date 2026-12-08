<?php

declare(strict_types=1);

namespace App\Services\Security;

/**
 * The partial forms in which an identifier may reach a log or the audit trail (SEC-92): `a***@d***.com` and `+90 5** *** ** 73`.
 * Enough to recognise a record while debugging, never enough to name the person.
 */
final class PersonalDataMask
{
    public const string HIDDEN = '***';

    private const int PHONE_MIN_DIGITS = 8;

    public static function email(string $value): string
    {
        if (preg_match('/^([^@\s])[^@\s]*@([^@\s])[^@\s]*\.([A-Za-z]{2,})$/u', trim($value), $parts) !== 1) {
            return self::HIDDEN;
        }

        return $parts[1].self::HIDDEN.'@'.$parts[2].self::HIDDEN.'.'.$parts[3];
    }

    public static function phone(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (strlen($digits) < self::PHONE_MIN_DIGITS) {
            return self::HIDDEN;
        }

        // A number typed with a leading zero is the national form of the same number; one with the country code needs no prefix.
        $international = str_starts_with(trim($value), '+') || preg_match('/^90\d{10}$/', $digits) === 1 ? $digits : '90'.ltrim($digits, '0');

        return '+'.substr($international, 0, 2).' '.substr($international, 2, 1).'** *** ** '.substr($international, -2);
    }
}
