<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Identity\CodeKey;

/**
 * The one canonical form of a coupon code (DBC-23, KMP-31, KMP-32): outer space trimmed and only ASCII a-z raised to upper case.
 * A Turkish "ı" or "İ" stays as it is and fails the code pattern, so it can never turn into another letter.
 */
final class CouponCodeNormalizer
{
    public static function normalize(string $code): string
    {
        return CodeKey::of($code);
    }

    public static function isWellFormed(string $codeKey): bool
    {
        return preg_match(config()->string('coupons.code_pattern'), $codeKey) === 1;
    }
}
