<?php

declare(strict_types=1);

namespace App\Services\Reports;

/**
 * Text written into a CSV or spreadsheet cell: a value that starts like a formula gets a leading apostrophe so Excel and
 * Sheets show it as plain text (CSV injection).
 */
final class SpreadsheetText
{
    private const string FORMULA_STARTS = "=+-@\t\r";

    /**
     * A whole row for export lists whose text comes from outside the program; numbers stay numbers.
     *
     * @param  list<string|int>  $cells
     * @return list<string|int>
     */
    public static function row(array $cells): array
    {
        return array_map(static fn (string|int $cell): string|int => is_string($cell) ? self::safe($cell) : $cell, $cells);
    }

    public static function safe(string $value): string
    {
        return $value !== '' && str_contains(self::FORMULA_STARTS, $value[0]) ? "'".$value : $value;
    }
}
