<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\BackupType;
use App\Enums\QueueName;
use App\Services\Backup\BackupException;
use App\Services\Backup\BackupNotifier;
use App\Services\Backup\BackupRequestNotice;
use App\Services\Backup\BackupRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * "Back up now" from the admin panel: same runner, same encryption and destinations as the scheduled run.
 * The runner raises the failure mail itself, so the job does not retry.
 */
final class RunBackupJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout;

    public function __construct(public readonly BackupType $type, public readonly ?int $requestedByUserId = null)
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

    public function handle(BackupRunner $runner, BackupRequestNotice $notice): void
    {
        $result = $runner->run($this->type);
        $notice->succeeded($this->requestedByUserId, $result->name);
    }

    /**
     * A failure the runner raised was mailed by the runner; a job the worker stopped for its timeout never reached it.
     */
    public function failed(Throwable $exception): void
    {
        app(BackupRequestNotice::class)->failed($this->requestedByUserId);

        if (! $exception instanceof BackupException) {
            app(BackupNotifier::class)->failed($this->type, $exception->getMessage());
        }
    }
}
