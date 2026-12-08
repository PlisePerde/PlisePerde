<?php

declare(strict_types=1);

namespace App\Services\Catalog;

/**
 * Canonical form of a stock code (`product_variants.sku_key`, `materials.code_key`): upper case ASCII letters, digits, "-", "_"
 * and ".", without surrounding space. The input is refused rather than rewritten, so the code on the label is the code typed.
 */
final class SkuNormalizer
{
    public const string PATTERN = '/\A[A-Z0-9][A-Z0-9._-]*\z/';

    /**
     * Upper-cases the ASCII letters of a typed code (a locale-blind fold: stock codes are not Turkish text).
     */
    public static function fold(string $code): string
    {
        return strtr(trim($code), 'abcdefghijklmnopqrstuvwxyz', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ');
    }

    public static function isCanonical(string $code): bool
    {
        return preg_match(self::PATTERN, $code) === 1;
    }
}
