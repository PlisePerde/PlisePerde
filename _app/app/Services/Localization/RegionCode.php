<?php

declare(strict_types=1);

namespace App\Services\Localization;

use Locale;

/**
 * Whether two letters name a country or territory the intl library knows.
 */
final class RegionCode
{
    private const string UNKNOWN = 'ZZ';

    public static function exists(string $code): bool
    {
        // An unknown region has no name of its own: the library hands the code back.
        return $code !== self::UNKNOWN && Locale::getDisplayRegion('und-'.$code, 'en') !== $code;
    }
}
