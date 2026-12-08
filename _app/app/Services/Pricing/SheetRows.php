<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Exceptions\Pricing\SheetTooLargeException;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Throwable;

/**
 * Reads the first sheet of an Excel (.xlsx) or CSV file as rows of trimmed text, for the price imports. A CSV's separator is
 * sniffed from its first line (`;` or `,`); the row count is capped by `pricing.import_max_rows`. Cell values become text without rounding.
 */
final class SheetRows
{
    public const array EXTENSIONS = ['csv', 'xlsx'];

    private const int SNIFF_BYTES = 4096;

    /**
     * @return list<list<string>>
     *
     * @throws RuntimeException when the file cannot be read
     * @throws SheetTooLargeException when it has more rows than an import takes
     */
    public function rows(string $path, string $extension): array
    {
        $reader = $extension === 'csv' ? new CsvReader($this->csvOptions($path)) : new XlsxReader;
        $rows = [];

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    if (count($rows) >= config()->integer('pricing.import_max_rows')) {
                        throw new SheetTooLargeException('The table has more rows than an import takes.');
                    }

                    $rows[] = array_map($this->cellText(...), $row->toArray());
                }

                break;
            }
        } finally {
            $this->close($reader);
        }

        return $rows;
    }

    private function csvOptions(string $path): CsvOptions
    {
        $options = new CsvOptions;
        $first = (string) strtok((string) file_get_contents($path, false, null, 0, self::SNIFF_BYTES), "\n");
        $options->FIELD_DELIMITER = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';

        return $options;
    }

    private function close(CsvReader|XlsxReader $reader): void
    {
        try {
            $reader->close();
        } catch (Throwable $exception) {
            // Nothing is open when opening failed; anything else that stops the close is reported.
            report($exception);
        }
    }

    private function cellText(mixed $value): string
    {
        // The shortest text that reads back as the same number: nothing is rounded away, so a value with more decimals than an
        // amount may have is refused by the importer instead of being cut (FYT-21).
        if (is_float($value)) {
            $text = var_export($value, true);

            return str_ends_with($text, '.0') ? substr($text, 0, -2) : $text;
        }

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
