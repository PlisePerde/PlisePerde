<?php

declare(strict_types=1);

namespace App\Services\Imports;

use App\Exceptions\Pricing\SheetTooLargeException;
use App\Services\Pricing\SheetRows;
use Throwable;

/**
 * The rows of an uploaded CSV or Excel file with a header line, keyed by the header names.
 */
final readonly class SheetFile
{
    public function __construct(private SheetRows $sheet) {}

    /**
     * @param  list<string>  $required  header names the file must carry
     * @param  array<string, string>  $labels  the readable header of a column by its machine name; a file written with either name reads the same
     * @return array{rows: array<int, array<string, string>>, error: string|null} rows keyed by the line number a spreadsheet shows
     */
    public function read(string $path, string $extension, array $required, array $labels = []): array
    {
        // ASCII letters only: a file extension is never Turkish text.
        $extension = strtr($extension, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz');

        try {
            $lines = $this->sheet->rows($path, in_array($extension, SheetRows::EXTENSIONS, true) ? $extension : 'csv');
        } catch (SheetTooLargeException) {
            return ['rows' => [], 'error' => 'too_many_rows'];
        } catch (Throwable) {
            return ['rows' => [], 'error' => 'unreadable_file'];
        }

        $byLabel = array_flip($labels);
        $header = array_map(static function (string $cell) use ($byLabel): string {
            $name = trim(ltrim($cell, "\xEF\xBB\xBF"));

            return $byLabel[$name] ?? $name;
        }, $lines[0] ?? []);

        if (array_diff($required, $header) !== []) {
            return ['rows' => [], 'error' => 'header'];
        }

        $rows = [];

        foreach (array_slice($lines, 1, null, false) as $index => $cells) {
            if (array_filter($cells, static fn (string $cell): bool => $cell !== '') === []) {
                continue;
            }

            $row = [];

            foreach ($header as $position => $name) {
                $row[$name] = $cells[$position] ?? '';
            }

            $rows[$index + 2] = $row;
        }

        return ['rows' => $rows, 'error' => $rows === [] ? 'empty' : null];
    }
}
