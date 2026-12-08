<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Audit\AuditLogger;
use App\Services\Reports\SpreadsheetText;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A small report as a CSV file: every download is written to the audit log and no cell can run as a formula. The caller
 * checks who may have the file.
 */
final class CsvDownload
{
    /**
     * @param  list<string>  $header
     * @param  list<list<string|int>>  $rows
     */
    public static function make(string $fileName, string $event, array $header, array $rows): StreamedResponse
    {
        app(AuditLogger::class)->record('export', $event, 'Report exported', ['rows' => count($rows)], null, Auth::user());

        return response()->streamDownload(static function () use ($header, $rows): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, SpreadsheetText::row($row), ';', '"', '');
            }

            fclose($out);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
