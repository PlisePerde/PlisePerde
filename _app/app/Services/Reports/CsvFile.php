<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Services\Localization\MinorUnits;

/**
 * The shape every CSV file the panels hand out shares, so Turkish Excel opens each one the same way: UTF-8 with a byte order
 * mark, semicolon between cells and a decimal comma in amounts (a number with its currency in one cell is not a number).
 */
final class CsvFile
{
    public const string BOM = "\xEF\xBB\xBF";

    public const string DELIMITER = ';';

    /**
     * @param  resource  $stream
     */
    public static function begin(mixed $stream): void
    {
        fwrite($stream, self::BOM);
    }

    /**
     * An amount as a spreadsheet cell: digits and a decimal comma, no currency (the currency is a column of its own).
     */
    public static function amount(int $minor): string
    {
        return str_replace('.', ',', MinorUnits::format($minor));
    }
}
