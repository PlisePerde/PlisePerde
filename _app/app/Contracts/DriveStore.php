<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Backup\BackupException;
use App\Services\Backup\Drive\DriveFile;

/**
 * The offsite folder that receives the full backup every few days (T-1B.11.06). Drivers: Google Drive and a fake.
 */
interface DriveStore
{
    /**
     * Uploads one local archive under the given name.
     *
     * @throws BackupException
     */
    public function upload(string $localPath, string $name): DriveFile;

    /**
     * @return list<DriveFile> the archives in the folder, newest name first
     *
     * @throws BackupException
     */
    public function list(): array;

    /**
     * @throws BackupException
     */
    public function delete(DriveFile $file): void;
}
