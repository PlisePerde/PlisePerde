<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Services\Backup\BackupException;
use App\Services\Backup\BackupNotifier;
use App\Services\Backup\BackupRequestNotice;
use App\Services\Backup\Drive\DriveBackupShipper;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * "Send to Google Drive now" from the admin panel: the same shipper as the scheduled run, without the interval check.
 * The shipper records and mails a failure itself, so the job does not retry.
 */
final class ShipBackupToDriveJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public readonly ?int $requestedByUserId = null)
    {
        $this->onQueue(QueueName::Low->value);
        $this->timeout = config()->integer('ops_backup.job_timeout_seconds');
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(DriveBackupShipper $shipper, BackupRequestNotice $notice): void
    {
        if ($shipper->isEnabled() && $shipper->hasArchivePassword()) {
            $notice->succeeded($this->requestedByUserId, $shipper->ship()->name);
        }
    }

    /**
     * The shipper mails its own failures; a job the worker stopped for its timeout never reached that code.
     */
    public function failed(Throwable $exception): void
    {
        app(BackupRequestNotice::class)->failed($this->requestedByUserId);

        if (! $exception instanceof BackupException) {
            app(BackupNotifier::class)->driveFailed($exception->getMessage());
        }
    }
}
