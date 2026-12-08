<?php

declare(strict_types=1);

namespace App\Services\Inventory;

/**
 * The note a stock movement carries. The stock count writes a technical note ("stock count 01J..."); screens and exports show it
 * in the staff language.
 */
final class MovementNote
{
    private const string COUNT_PREFIX = 'stock count ';

    public static function isCount(string $note): bool
    {
        return str_starts_with($note, self::COUNT_PREFIX);
    }

    public static function readable(string $note): string
    {
        return self::isCount($note) ? (string) __('stock_origin.count_note', ['session' => substr($note, strlen(self::COUNT_PREFIX))]) : $note;
    }
}
