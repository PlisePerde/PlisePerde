<?php

declare(strict_types=1);

namespace App\Services\Backup\Restore;

use App\Enums\BackupType;
use App\Services\Backup\Archive\ArchiveReader;
use App\Services\Backup\BackupConfig;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\BackupException;
use App\Services\Backup\BackupFile;
use App\Services\Backup\BackupRunLog;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Restore rehearsal (BCK-10..12, AC-OPS-04): downloads the newest archive of a type, verifies it (BCK-12), restores the
 * dump into a scratch database that is never the live one, compares table row counts with the manifest, times every phase
 * (ölçülen RTO) and writes the report to the rehearsal log. Refuses to run while any outbound switch is open (BCK-11).
 */
final readonly class RestoreRehearsal
{
    public function __construct(
        private BackupConfig $config,
        private BackupDestinations $destinations,
        private OutboundGuard $outbound,
        private ScratchDatabase $scratch,
        private RehearsalLog $log,
        private RestoredDataChecks $checks,
        private BackupRunLog $runs,
    ) {}

    /**
     * @param  CarbonImmutable|null  $incidentAt  the moment of the rehearsed loss; the measured RPO is counted from it
     * @return array<string, mixed> the rehearsal report
     *
     * @throws BackupException
     */
    public function run(BackupType $type, ?string $destination = null, ?CarbonImmutable $incidentAt = null): array
    {
        $open = $this->outbound->openSwitches();

        if ($open !== []) {
            throw new BackupException('Outbound services are still open ('.implode(', ', $open).'); run ops:disable-outbound first (BCK-11).');
        }

        $file = $this->newest($type, $destination);
        $workDirectory = config('ops_backup.temp_path').'/rehearsal-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($workDirectory, 0700);
        $report = ['at' => CarbonImmutable::now('UTC')->toIso8601String(), 'archive' => $file->path, 'destination' => $file->destination, 'size_bytes' => $file->sizeBytes, 'ok' => false];
        $timer = new PhaseTimer;
        $archive = null;
        /** @var array<string, array{status: string, detail: string}> $checks filled while the restored copy exists */
        $checks = [];

        try {
            $local = $timer->measure('download', fn (): string => $this->destinations->download($file, $workDirectory));
            $archive = $timer->measure('open', fn (): ArchiveReader => new ArchiveReader($local, $this->config->archivePassword()));
            $manifest = $archive->manifest();
            $dump = $workDirectory.'/dump.sql';
            $report['dump_header'] = $timer->measure('verify', fn (): string => $archive->extractVerifiedDump($dump));

            $extracted = $type->includesFiles() ? $timer->measure('files', fn (): int => $archive->extractFiles($workDirectory.'/files')) : null;

            if ($extracted !== null) {
                $report['files'] = $extracted;
            }

            $archive->close();
            $archive = null;
            // The closure of the restored copy writes `$checks` by reference; an arrow function would capture a copy.
            $inspect = function (Connection $restored) use (&$checks): void {
                $checks = $this->checks->run($restored);
            };
            $report['mismatches'] = $timer->measure('restore', fn (): array => $this->scratch->restoreAndCompare($dump, (array) ($manifest['table_counts'] ?? []), (string) ($manifest['database_driver'] ?? ''), $inspect));
            $report['checks'] = $checks;

            if ($extracted !== null && isset($manifest['file_count']) && $extracted !== (int) $manifest['file_count']) {
                $report['mismatches'][] = 'files: expected '.(int) $manifest['file_count'].', extracted '.$extracted;
            }

            $report['ok'] = $report['mismatches'] === [] && ! in_array('fail', array_column($checks, 'status'), true);
        } catch (Throwable $exception) {
            $report['error'] = $exception->getMessage();
        } finally {
            $archive?->close();
            File::deleteDirectory($workDirectory);
        }

        $report['seconds'] = $timer->all();
        $report['rpo_minutes'] = (int) $file->createdAt->diffInMinutes($incidentAt ?? CarbonImmutable::now('UTC'));

        if ($report['ok']) {
            $this->runs->restoreTested(basename($file->path));
        }

        $this->log->append($report);

        return $report;
    }

    private function newest(BackupType $type, ?string $destination): BackupFile
    {
        $file = $this->destinations->list($type, $destination)[0] ?? null;

        if (! $file instanceof BackupFile) {
            throw new BackupException('No '.$type->value.' archive found to rehearse.');
        }

        return $file;
    }
}
