<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupTrigger;
use App\Enums\BackupType;
use App\Services\Backup\Archive\ArchiveWriter;
use App\Services\Backup\Dump\DumperFactory;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs one backup of one type: dump and/or files into an AES-256 archive, then copies it to every destination.
 * A failure of any step or destination raises the failure mail and throws (BCK-05); the temp folder is always cleaned.
 * After a successful run the archives beyond the retention count are deleted, so the newest one pushes the oldest out.
 */
final readonly class BackupRunner
{
    public const string LOCK = 'ops-backup-run';

    private const int LOCK_SLACK_SECONDS = 300;

    public function __construct(
        private BackupConfig $config,
        private BackupDestinations $destinations,
        private DumperFactory $dumpers,
        private BackupNotifier $notifier,
        private BackupPruner $pruner,
        private BackupRunLog $runs,
    ) {}

    public function run(BackupType $type, BackupTrigger $trigger = BackupTrigger::Manual): BackupResult
    {
        $started = microtime(true);
        $workDirectory = config('ops_backup.temp_path').'/'.$type->value.'-'.bin2hex(random_bytes(4));
        $name = '';
        $size = 0;
        $rows = [];
        // One backup at a time: a second start (cron plus the panel button) would write the same archive name and race the pruning.
        $lock = Cache::lock(self::LOCK, config()->integer('ops_backup.job_timeout_seconds') + self::LOCK_SLACK_SECONDS);

        if (! $lock->get()) {
            throw new BackupException('Another backup is already running.');
        }

        try {
            File::ensureDirectoryExists($workDirectory, 0700);
            $now = CarbonImmutable::now('UTC');
            $name = $this->destinations->fileName($type, $now);
            $archivePath = $workDirectory.'/'.$name;
            $rows = $this->runs->start($type, $trigger, $this->config->destinations());

            $this->buildArchive($type, $archivePath, $workDirectory, $now);
            $size = (int) filesize($archivePath);
            $this->upload($type, $name, $archivePath, $rows, $size);
        } catch (Throwable $exception) {
            // Rows the upload already closed keep their result; the rest end as failed with the reason.
            foreach ($rows as $row) {
                $this->runs->failed($row, $exception->getMessage());
            }

            $this->notifier->failed($type, $exception->getMessage());

            throw $exception instanceof BackupException ? $exception : new BackupException($exception->getMessage(), 0, $exception);
        } finally {
            File::deleteDirectory($workDirectory);
            $lock->release();
        }

        $this->pruneQuietly($type);

        return new BackupResult($type, $name, $size, $this->config->destinations(), ! $this->config->onlyLocal(), microtime(true) - $started);
    }

    /**
     * A cleanup problem never turns a finished backup into a failed one; `backup:clean` tries again.
     */
    private function pruneQuietly(BackupType $type): void
    {
        try {
            $this->pruner->pruneType($type);
        } catch (Throwable $exception) {
            Log::warning('Backup retention could not be applied: '.class_basename($exception));
        }
    }

    private function buildArchive(BackupType $type, string $archivePath, string $workDirectory, CarbonImmutable $now): void
    {
        $archive = new ArchiveWriter($archivePath, $this->config->archivePassword());
        $manifest = ['type' => $type->value, 'created_at' => $now->toIso8601String(), 'environment' => app()->environment()];

        if ($type->includesDatabase()) {
            $dumpPath = $workDirectory.'/dump.sql';
            // The counts are those of the dump, not of the live tables afterwards: a rehearsal compares the restore with them.
            $tableCounts = $this->dumpers->make()->dump($dumpPath);
            $archive->addFile(ArchiveWriter::DUMP, $dumpPath);
            $manifest += ['database_driver' => $this->dumpers->driver(), 'database_sha256' => hash_file('sha256', $dumpPath), 'table_counts' => $tableCounts];
        }

        if ($type->includesFiles()) {
            $manifest['file_count'] = $archive->addDirectory((string) config('ops_backup.files.source'), ArchiveWriter::FILES_PREFIX, $this->config->fileExcludes());
        }

        $archive->addString(ArchiveWriter::MANIFEST, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $archive->close();
    }

    /**
     * @param  array<string, int>  $rows  destination => backup_runs id; closed rows are removed
     */
    private function upload(BackupType $type, string $name, string $archivePath, array &$rows, int $size): void
    {
        $failed = [];
        $checksum = (string) hash_file('sha256', $archivePath);

        foreach ($this->config->destinations() as $destination) {
            try {
                $this->destinations->put($destination, $type, $name, $archivePath);
                if (isset($rows[$destination])) {
                    $this->runs->succeeded($rows[$destination], $name, $size, $checksum);
                    unset($rows[$destination]);
                }
            } catch (Throwable $exception) {
                $failed[] = $destination.' ('.class_basename($exception).')';
            }
        }

        if ($failed !== []) {
            throw new BackupException('Upload failed for: '.implode(', ', $failed).'.');
        }
    }
}
