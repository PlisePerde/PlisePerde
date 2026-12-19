<?php

declare(strict_types=1);

namespace App\Services\Catalog\Colours;

/**
 * How light a `#RRGGBB` colour is (WCAG 2.x relative luminance): the order inside a tone and whether pleats are drawn on it with light lines.
 */
final class ColourLuminance
{
    /** Below this relative luminance a colour counts as dark. */
    private const float DARK = 0.18;

    public static function of(string $hex): float
    {
        $channel = static function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $channel(substr($hex, 1, 2)) + 0.7152 * $channel(substr($hex, 3, 2)) + 0.0722 * $channel(substr($hex, 5, 2));
    }

    public static function isDark(string $hex): bool
    {
        return self::of($hex) < self::DARK;
    }
}
