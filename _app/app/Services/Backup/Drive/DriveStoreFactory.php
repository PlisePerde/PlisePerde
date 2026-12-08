<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

use App\Contracts\DriveStore;
use App\Services\Backup\BackupException;

/**
 * Builds the offsite store named by `ops_backup.drive.driver`. The fake driver is refused in production.
 */
final readonly class DriveStoreFactory
{
    private const string FAKE = 'fake';

    /**
     * @throws BackupException
     */
    public function make(): DriveStore
    {
        $driver = config()->string('ops_backup.drive.driver');
        $class = config()->array('ops_backup.drive.drivers')[$driver] ?? null;

        if (! is_string($class) || ($driver === self::FAKE && app()->isProduction())) {
            throw new BackupException('Unknown Google Drive driver: '.$driver.'.');
        }

        $store = app($class);

        if (! $store instanceof DriveStore) {
            throw new BackupException('The Google Drive driver '.$driver.' does not implement the store contract.');
        }

        return $store;
    }
}
