<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Services\Backup\BackupRunner;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * BCK-06: no schema change while a backup is dumping, and no backup while the schema changes. The migration takes the backup
 * lock (waiting for a running backup to finish) and gives it back when it ends; after a failed migration the lock expires by
 * itself. A first installation has no lock table yet and simply goes on.
 */
final class HoldBackupLockDuringMigrations
{
    private ?Lock $lock = null;

    /**
     * @throws LockTimeoutException when a backup does not finish in time: the migration is refused
     */
    public function started(MigrationsStarted $event): void
    {
        try {
            $lock = Cache::lock(BackupRunner::LOCK, config()->integer('ops_backup.migration_lock.seconds'));
            $lock->block(config()->integer('ops_backup.migration_lock.wait_seconds'));
            $this->lock = $lock;
        } catch (LockTimeoutException $exception) {
            throw $exception;
        } catch (Throwable) {
            $this->lock = null;
        }
    }

    public function ended(MigrationsEnded $event): void
    {
        rescue(fn () => $this->lock?->release(), report: false);
        $this->lock = null;
    }
}
