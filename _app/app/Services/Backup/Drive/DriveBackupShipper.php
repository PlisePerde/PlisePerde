<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Contracts\DriveStore;
use App\Enums\BackupTrigger;
use App\Enums\BackupType;
use App\Services\Backup\BackupDestinations;
use App\Services\Backup\BackupException;
use App\Services\Backup\BackupFile;
use App\Services\Backup\BackupNotifier;
use App\Services\Backup\BackupRunLog;
use App\Services\Backup\BackupRunner;
use App\Settings\BackupSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends a full backup (database and files) to Google Drive every `settings: backup.drive_interval_days` days and
 * keeps the newest `backup.drive_retention_count` archives there (user decision 27.11.2026, T-1B.11.06). A recent
 * local full archive is sent as it is; otherwise one is made first. A failure is remembered, mailed to the admins and
 * thrown; the local backups are never touched by it.
 */
final readonly class DriveBackupShipper
{
    private const string DESTINATION = 'google_drive';

    public function __construct(
        private BackupSettings $settings,
        private BackupDestinations $destinations,
        private BackupRunner $runner,
        private DriveStoreFactory $stores,
        private DriveState $state,
        private BackupNotifier $notifier,
        private BackupRunLog $runs,
    ) {}

    public function isEnabled(): bool
    {
        return $this->settings->drive_enabled;
    }

    /**
     * An archive is never written without its password (BCK-02); knowing this before anything is queued keeps the failure out of the queue (T5-v1-001).
     */
    public function hasArchivePassword(): bool
    {
        return trim((string) $this->settings->archive_password) !== '';
    }

    /**
     * Never due while the Drive copy is off, the archive password is not set (every run would fail in the queue and mail the admins again), or has no credentials after the admins were told. Otherwise due when the last success is at least the interval of calendar days back and a failed attempt has waited
     * `ops_backup.drive.retry_hours`.
     */
    public function isDue(?CarbonImmutable $now = null): bool
    {
        $now ??= CarbonImmutable::now('UTC');
        $status = DriveStatus::read($this->settings, $this->state);
        $lastSuccess = $status->lastSuccessAt;

        // Without credentials the first attempt fails and mails the admins; trying again would only repeat that mail until the credentials are set.
        $toldAboutMissingCredentials = $status->state === DriveStatus::NOT_CONFIGURED && $status->lastError !== null;

        if (! $status->enabled() || ! $this->hasArchivePassword() || $toldAboutMissingCredentials || ($lastSuccess instanceof CarbonImmutable && $lastSuccess->startOfDay()->addDays($status->intervalDays)->greaterThan($now))) {
            return false;
        }

        $lastAttempt = $status->lastAttemptAt;
        $failedRecently = $status->lastError !== null && $lastAttempt instanceof CarbonImmutable
            && $lastAttempt->addHours(config()->integer('ops_backup.drive.retry_hours'))->greaterThan($now);

        return ! $failedRecently;
    }

    /**
     * @throws BackupException
     */
    public function ship(BackupTrigger $trigger = BackupTrigger::Manual): DriveFile
    {
        $now = CarbonImmutable::now('UTC');
        $rows = $this->runs->start(BackupType::Full, $trigger, [self::DESTINATION]);

        try {
            $store = $this->stores->make();
            $archive = $this->freshFullArchive($now);
            $uploaded = $store->upload($this->localPath($archive), basename($archive->path));
            $this->pruneRemote($store);
        } catch (Throwable $exception) {
            $message = Str::limit($exception->getMessage(), config()->integer('ops_backup.message_limit'));
            $this->state->recordFailure($message, $now);
            $this->notifier->driveFailed($message);
            array_map(fn (int $row) => $this->runs->failed($row, $message), $rows);

            throw $exception instanceof BackupException ? $exception : new BackupException($message, 0, $exception);
        }

        $this->state->recordSuccess($uploaded->name, $now);
        array_map(fn (int $row) => $this->runs->succeeded($row, $uploaded->name, (int) filesize($this->localPath($archive))), $rows);

        return $uploaded;
    }

    /**
     * The newest local full archive when it is recent enough and was not sent before, otherwise a new one.
     */
    private function freshFullArchive(CarbonImmutable $now): BackupFile
    {
        $newest = $this->newestLocalFull();

        if ($newest instanceof BackupFile
            && basename($newest->path) !== $this->state->lastFile()
            && $newest->createdAt->greaterThanOrEqualTo($now->subHours(config()->integer('ops_backup.drive.fresh_hours')))) {
            return $newest;
        }

        $this->runner->run(BackupType::Full);

        return $this->newestLocalFull() ?? throw new BackupException('No local full archive exists to send to Google Drive; `local` must be one of settings: backup.destinations.');
    }

    private function newestLocalFull(): ?BackupFile
    {
        return $this->destinations->list(BackupType::Full, BackupDestinations::LOCAL)[0] ?? null;
    }

    private function localPath(BackupFile $file): string
    {
        return config()->string('ops_backup.local_root').'/'.$file->path;
    }

    /**
     * Only archives this application named are counted and deleted; anything else in the folder is left alone.
     */
    private function pruneRemote(DriveStore $store): void
    {
        $archives = array_values(array_filter($store->list(), fn (DriveFile $file): bool => $this->destinations->isArchiveName(BackupType::Full, $file->name)));

        foreach (array_slice($archives, max(1, $this->settings->drive_retention_count)) as $old) {
            $store->delete($old);
        }
    }
}
