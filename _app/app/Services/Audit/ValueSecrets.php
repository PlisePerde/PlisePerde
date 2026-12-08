<?php

declare(strict_types=1);

namespace App\Services\Audit;

/**
 * Removes secrets that sit inside the text of an audit value: a bearer header, a secret query parameter, an IBAN or a card number.
 * Names, e-mail addresses and hashes stay, because an audit record exists to show what changed.
 */
final class ValueSecrets
{
    private const string HIDDEN = '[hidden]';

    private const string BEARER = '/\b(Bearer|Basic)\s+[A-Za-z0-9._~+\/=\-]{8,}/i';

    private const string PARAMETER = '/([?&;\s](?:access_token|api_key|apikey|token|secret|password|signature|key)=)[^&\s"\']+/i';

    private const string IBAN = '/\b[A-Z]{2}\d{2}(?:[ ]?[A-Z0-9]{4}){2,7}(?:[ ]?[A-Z0-9]{1,3})?\b/';

    private const string CARD = '/(?<!\d)(?:\d[ \-]?){12,18}\d(?!\d)/';

    private const int CARD_MIN_DIGITS = 13;

    public static function scrub(string $text): string
    {
        $text = preg_replace(self::BEARER, '$1 '.self::HIDDEN, $text) ?? $text;
        $text = preg_replace(self::PARAMETER, '$1'.self::HIDDEN, $text) ?? $text;
        $text = preg_replace(self::IBAN, self::HIDDEN, $text) ?? $text;

        return preg_replace_callback(self::CARD, static fn (array $match): string => self::isCardNumber($match[0]) ? self::HIDDEN : $match[0], $text) ?? $text;
    }

    private static function isCardNumber(string $run): bool
    {
        $digits = (string) preg_replace('/\D/', '', $run);

        if (strlen($digits) < self::CARD_MIN_DIGITS) {
            return false;
        }

        $sum = 0;

        foreach (array_reverse(str_split($digits)) as $position => $digit) {
            $value = (int) $digit * ($position % 2 === 1 ? 2 : 1);
            $sum += $value > 9 ? $value - 9 : $value;
        }

        return $sum % 10 === 0;
    }
}
