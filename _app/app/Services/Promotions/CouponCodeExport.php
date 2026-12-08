<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Reports\SpreadsheetText;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The codes of one coupon as CSV rows (KMP-30): code, status, uses and batch. Codes are ASCII A-Z, 0-9 and "-" and never start with "-",
 * so a spreadsheet cannot read a cell as a formula.
 */
final class CouponCodeExport
{
    /**
     * @return array<string, string> batch key => batch key with its number of codes
     */
    public function batches(int $promotionId): array
    {
        $batches = [];

        foreach (DB::table('promotion_codes')->where('promotion_id', $promotionId)->whereNotNull('batch_key')->groupBy('batch_key')->orderBy('batch_key')->selectRaw('batch_key, count(*) as total')->get() as $row) {
            $batches[(string) $row->batch_key] = $row->batch_key.' ('.$row->total.')';
        }

        return $batches;
    }

    /**
     * @return list<string> column headings
     */
    public function headings(): array
    {
        return ['code', 'is_active', 'usage_limit', 'usage_count', 'batch'];
    }

    /**
     * @return iterable<list<string|int>>
     */
    public function rows(int $promotionId, ?string $batch = null): iterable
    {
        foreach (DB::table('promotion_codes')->where('promotion_id', $promotionId)->when($batch !== null, static fn ($query) => $query->where('batch_key', $batch))->orderBy('id')->lazyById(500) as $row) {
            yield [(string) $row->code_key, (int) $row->is_active, $row->usage_limit === null ? '' : (int) $row->usage_limit, (int) $row->usage_count, (string) $row->batch_key];
        }
    }

    /**
     * Writes the export row by row to an open stream, so a large coupon never sits in memory as one string.
     *
     * @param  resource  $stream
     */
    public function write($stream, int $promotionId, ?string $batch = null): void
    {
        fputcsv($stream, $this->headings(), ',', '"', '');

        foreach ($this->rows($promotionId, $batch) as $row) {
            fputcsv($stream, SpreadsheetText::row($row), ',', '"', '');
        }
    }

    /**
     * The whole export as CSV text.
     */
    public function csv(int $promotionId, ?string $batch = null): string
    {
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('The temporary export stream could not be opened.');
        }

        $this->write($stream, $promotionId, $batch);
        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
