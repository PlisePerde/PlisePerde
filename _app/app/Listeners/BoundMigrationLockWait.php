<?php

declare(strict_types=1);

namespace App\Listeners;

use Illuminate\Database\Events\MigrationsStarted;
use Illuminate\Support\Facades\DB;

/**
 * A migration run on MySQL or MariaDB waits only a short time for a metadata lock (migrations-policy.md, MIG-RB-04). SQLite has no such
 * session setting.
 */
final class BoundMigrationLockWait
{
    public function handle(MigrationsStarted $event): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('SET SESSION lock_wait_timeout = '.config()->integer('ops.migration_lock_wait_seconds'));
        }
    }
}
