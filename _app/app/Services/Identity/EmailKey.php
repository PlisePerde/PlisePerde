<?php

declare(strict_types=1);

namespace App\Services\Identity;

/**
 * Canonical key of an e-mail address for uniqueness: trimmed, ASCII lower-cased and with an international domain in Punycode, so "Ali@example.com" and "ali@example.com" are one account (DBC-21, DBC-23).
 */
final class EmailKey
{
    private const string UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const string LOWER = 'abcdefghijklmnopqrstuvwxyz';

    public static function of(string $email): string
    {
        $email = trim($email);
        $at = strrpos($email, '@');

        // An international domain is stored in its Punycode form, so both spellings are one address.
        if ($at !== false && preg_match('/[^\x00-\x7F]/', substr($email, $at + 1)) === 1) {
            $domain = idn_to_ascii(substr($email, $at + 1), IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            $email = $domain === false ? $email : substr($email, 0, $at + 1).$domain;
        }

        return strtr($email, self::UPPER, self::LOWER);
    }
}
