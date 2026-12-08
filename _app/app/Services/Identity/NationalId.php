<?php

declare(strict_types=1);

namespace App\Services\Identity;

/**
 * The Turkish republic identity number (T.C. kimlik no, CK-006): 11 digits, the first not zero, the 10th and 11th digits are check
 * digits of the first nine and ten. It is personal data (KVKK), so it is only ever shown masked.
 */
final class NationalId
{
    private const int VISIBLE_HEAD = 2;

    private const int VISIBLE_TAIL = 2;

    /**
     * The digits of what a person typed; spaces, dots and dashes are tolerated.
     */
    public static function normalize(mixed $value): string
    {
        return (string) preg_replace('/\D/', '', (string) $value);
    }

    public static function isValid(string $digits): bool
    {
        if (preg_match('/^[1-9][0-9]{10}$/', $digits) !== 1) {
            return false;
        }

        $d = array_map(intval(...), str_split($digits));
        $tenth = ((($d[0] + $d[2] + $d[4] + $d[6] + $d[8]) * 7) - ($d[1] + $d[3] + $d[5] + $d[7])) % 10;

        return $d[9] === ($tenth + 10) % 10 && $d[10] === array_sum(array_slice($d, 0, 10)) % 10;
    }

    /**
     * `12•••••••90`: enough for the member to recognise the number, not enough to use it.
     */
    public static function mask(?string $digits): string
    {
        if ($digits === null || $digits === '') {
            return '';
        }

        $hidden = max(0, strlen($digits) - self::VISIBLE_HEAD - self::VISIBLE_TAIL);

        return substr($digits, 0, self::VISIBLE_HEAD).str_repeat('•', $hidden).substr($digits, -self::VISIBLE_TAIL);
    }
}
