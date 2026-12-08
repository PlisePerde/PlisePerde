<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceSheetText;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Exceptions\Pricing\SheetTooLargeException;
use Throwable;

/**
 * Turns an Excel (.xlsx) or CSV price table into the `width_mm;height_mm;amount` text that PriceMatrixImporter validates (FYT-20).
 * Two layouts are read: a list (three columns, an optional header row) and a grid (widths across the first row, heights down the
 * first column, an empty or label cell in the corner). In a list the problem line is the row the user sees in Excel; in a grid it
 * counts cells in reading order; either way {@see read()} names the spreadsheet cell of each line's width, height and amount. Cell values become text without rounding; the importer alone decides what is valid.
 */
final readonly class PriceTableFileReader
{
    public function __construct(private SheetRows $sheet) {}

    /**
     * @throws PriceMatrixImportException
     */
    public function toText(string $path, string $extension): string
    {
        return $this->read($path, $extension)->text;
    }

    /**
     * @throws PriceMatrixImportException
     */
    public function read(string $path, string $extension): PriceSheetText
    {
        $extension = strtr($extension, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');

        if (! in_array($extension, SheetRows::EXTENSIONS, true)) {
            throw new PriceMatrixImportException([['line' => null, 'code' => 'unreadable_file']]);
        }

        $size = filesize($path);

        if ($size === false || $size > config()->integer('pricing.import_max_bytes')) {
            throw new PriceMatrixImportException([['line' => null, 'code' => 'unreadable_file']]);
        }

        try {
            $rows = $this->sheet->rows($path, $extension);
        } catch (SheetTooLargeException) {
            throw new PriceMatrixImportException([['line' => null, 'code' => 'too_many_rows']]);
        } catch (Throwable) {
            throw new PriceMatrixImportException([['line' => null, 'code' => 'unreadable_file']]);
        }

        return $this->isGrid($rows) ? $this->gridToList($rows) : $this->listToText($rows);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function isGrid(array $rows): bool
    {
        $first = $rows[0] ?? [];

        if (count($first) < 3 || $this->isStep($first[0])) {
            return false;
        }

        return array_all(array_slice($first, 1), fn ($cell): bool => $this->isStep($cell));
    }

    private function isStep(string $cell): bool
    {
        return preg_match('/^\d+$/', $cell) === 1;
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function listToText(array $rows): PriceSheetText
    {
        $lines = [];
        $coordinates = [];

        foreach ($rows as $index => $row) {
            $cells = array_slice(array_pad($row, 3, ''), 0, 3);
            $isHeader = $index === 0 && $cells[0] !== '' && ! $this->isStep($cells[0]);
            $lines[] = $isHeader || implode('', $cells) === '' ? '' : implode(';', $cells);
            $coordinates[$index + 1] = ['width' => $this->cellName(0, $index), 'height' => $this->cellName(1, $index), 'amount' => $this->cellName(2, $index)];
        }

        return new PriceSheetText(implode("\n", $lines), $coordinates);
    }

    /**
     * Each grid row becomes one list line per width, so a blank cell shows up as an incomplete cell with its row number.
     *
     * @param  list<list<string>>  $rows
     */
    private function gridToList(array $rows): PriceSheetText
    {
        $widths = array_slice($rows[0], 1);
        $lines = [''];
        $coordinates = [];

        foreach (array_slice($rows, 1, null, true) as $rowIndex => $row) {
            $height = $row[0] ?? '';

            if (implode('', $row) === '') {
                $lines[] = '';

                continue;
            }

            foreach ($widths as $index => $width) {
                $lines[] = $width.';'.$height.';'.($row[$index + 1] ?? '');
                $coordinates[count($lines)] = ['width' => $this->cellName($index + 1, 0), 'height' => $this->cellName(0, $rowIndex), 'amount' => $this->cellName($index + 1, $rowIndex)];
            }
        }

        return new PriceSheetText(implode("\n", $lines), $coordinates);
    }

    /**
     * The spreadsheet name of a cell ("C4") from zero-based column and row.
     */
    private function cellName(int $column, int $row): string
    {
        $letters = '';

        for ($left = $column + 1; $left > 0; $left = intdiv($left - 1, 26)) {
            $letters = chr(65 + (($left - 1) % 26)).$letters;
        }

        return $letters.($row + 1);
    }
}
