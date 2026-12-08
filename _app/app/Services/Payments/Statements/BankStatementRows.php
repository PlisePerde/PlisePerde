<?php

declare(strict_types=1);

namespace App\Services\Payments\Statements;

use App\Services\Imports\SheetFile;
use App\Services\Localization\MinorUnits;
use Carbon\CarbonImmutable;

/**
 * A bank's CSV or Excel export read into movements. The header needs the date, amount and description columns named in
 * config/bank_statement.php; the sender column is optional.
 * Only incoming money is kept: outgoing rows (a leading minus) are counted and left out.
 */
final readonly class BankStatementRows
{
    public function __construct(private SheetFile $files) {}

    /**
     * @return array{movements: list<array{booked_on: string, amount_minor: int, description: string, payer: string|null}>, errors: list<array{line: int, code: string}>, outgoing: int}
     */
    public function read(string $path, string $extension): array
    {
        $columns = config()->array('bank_statement.columns');
        $file = $this->files->read($path, $extension, [(string) $columns['booked_on'], (string) $columns['amount'], (string) $columns['description']]);

        if ($file['error'] !== null) {
            return ['movements' => [], 'errors' => [['line' => 1, 'code' => $file['error']]], 'outgoing' => 0];
        }

        $movements = [];
        $errors = [];
        $outgoing = 0;

        foreach ($file['rows'] as $line => $row) {
            if (str_starts_with(trim($row[$columns['amount']]), '-')) {
                $outgoing++;

                continue;
            }

            $day = $this->day($row[$columns['booked_on']]);
            $amount = $this->amount($row[$columns['amount']]);

            if ($day === null || $amount === null) {
                $errors[] = ['line' => $line, 'code' => $day === null ? 'date' : 'amount'];

                continue;
            }

            $payer = trim($row[$columns['payer']] ?? '');
            $movements[] = ['booked_on' => $day, 'amount_minor' => $amount, 'description' => mb_substr(trim($row[$columns['description']]), 0, 500), 'payer' => $payer === '' ? null : mb_substr($payer, 0, 190)];
        }

        return ['movements' => $movements, 'errors' => $errors, 'outgoing' => $outgoing];
    }

    private function day(string $text): ?string
    {
        // An Excel date cell arrives with a time; only the day matters.
        $text = substr(trim($text), 0, 10);
        $format = preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) === 1 ? 'Y-m-d' : (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $text) === 1 ? 'd.m.Y' : null);

        if ($format === null) {
            return null;
        }

        $day = CarbonImmutable::createFromFormat('!'.$format, $text);

        return $day instanceof CarbonImmutable && $day->format($format) === $text ? $day->toDateString() : null;
    }

    /**
     * "1.234,56", "1234,56" or "1234.56". A lone dot followed by three digits is a thousands mark in a Turkish export.
     */
    private function amount(string $text): ?int
    {
        // Spaces, a plus sign and the currency written beside the figure (a code or a symbol) are not part of the number.
        $number = (string) preg_replace('/\s|\+|\p{Sc}|(?:TL|[A-Z]{3})$/u', '', trim($text));

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$|^\d+(,\d{1,2})?$/', $number) === 1) {
            $number = str_replace(['.', ','], ['', '.'], $number);
        } elseif (preg_match('/^\d+\.\d{1,2}$/', $number) !== 1) {
            return null;
        }

        $minor = MinorUnits::parse($number);

        return $minor > 0 ? $minor : null;
    }
}
