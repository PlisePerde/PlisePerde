<?php

declare(strict_types=1);

namespace App\Services\Reports;

use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes export rows as an Excel workbook (.xlsx), one row at a time: the writer streams each row to disk as it arrives, so a
 * long range never sits in memory. A cell is text, so nothing is run as a formula; only the columns the caller names as amounts
 * are numbers (two decimals), so Excel can add them up.
 */
final readonly class AccountingSpreadsheet
{
    public const string EXTENSION = 'xlsx';

    private const string AMOUNT_FORMAT = '0.00';

    public const string CONTENT_TYPE = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    /**
     * @param  string  $target  a file path, or `php://output` to stream to the browser
     * @param  iterable<int, list<string>>  $rows
     * @param  list<int>  $amountColumns  zero-based columns written as numbers (a value that is not a plain decimal stays text, as does the header row)
     */
    public function write(string $target, iterable $rows, array $amountColumns = []): void
    {
        $writer = new Writer;
        $writer->openToFile($target);
        $amount = (new Style)->setFormat(self::AMOUNT_FORMAT);
        $first = true;

        foreach ($rows as $row) {
            $writer->addRow($amountColumns === [] || $first ? Row::fromValues($row) : new Row(array_map(
                static fn (string $value, int $column): Cell => in_array($column, $amountColumns, true) && preg_match('/^-?\d{1,15}(\.\d{1,2})?$/', $value) === 1 ? Cell::fromValue((float) $value, $amount) : Cell::fromValue($value),
                $row,
                array_keys($row),
            )));
            $first = false;
        }

        $writer->close();
    }
}
