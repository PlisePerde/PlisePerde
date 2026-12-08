<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Services\Catalog\SkuNormalizer;

/**
 * Canonical key of a business code (SKU, coupon code): outer space removed and only ASCII a-z upper-cased (contract.md "Metin ve
 * eşitlik", KMP-32). A Turkish letter stays what it is, so it never turns into a different, valid code.
 */
final class CodeKey
{
    /** The one stock-code shape (conventions.md section 5). */
    public const string SKU_PATTERN = SkuNormalizer::PATTERN;

    private const string LOWER = 'abcdefghijklmnopqrstuvwxyz';

    private const string UPPER = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    public static function of(string $code): string
    {
        return strtr(trim($code), self::LOWER, self::UPPER);
    }
}
