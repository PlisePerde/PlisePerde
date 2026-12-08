<?php

declare(strict_types=1);

namespace App\Services\Pricing;

/**
 * Which kind of spreadsheet an upload is. A file is stored under the extension of its detected type, so a CSV (plain text) is
 * kept as `.txt`; the name the person gave it is what says "csv" or "xlsx".
 */
final class SheetExtension
{
    public static function of(string $originalName, string $storedPath): string
    {
        $named = self::lower(pathinfo($originalName, PATHINFO_EXTENSION));

        return in_array($named, SheetRows::EXTENSIONS, true) ? $named : pathinfo($storedPath, PATHINFO_EXTENSION);
    }

    private static function lower(string $text): string
    {
        // ASCII letters only: a file extension is never Turkish text.
        return strtr($text, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');
    }
}
