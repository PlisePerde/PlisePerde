<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use Carbon\CarbonImmutable;
use RuntimeException;

/**
 * The popular and the empty searches the report shows, one row each (BZ-03).
 */
final readonly class SearchExport
{
    public function __construct(private SearchLog $log) {}

    public function csv(CarbonImmutable $from, CarbonImmutable $to, string $locale): string
    {
        $stream = fopen('php://temp', 'w+b');

        if ($stream === false) {
            throw new RuntimeException('The temporary export stream could not be opened.');
        }

        CsvFile::begin($stream);
        fputcsv($stream, ['list', 'query', 'searches'], ';', '"', '');

        foreach ($this->log->report($from, $to, $locale) as $list => $rows) {
            foreach ($rows as $row) {
                fputcsv($stream, SpreadsheetText::row([$list, $row['query'], $row['searches']]), ';', '"', '');
            }
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
