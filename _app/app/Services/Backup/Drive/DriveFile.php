<?php

declare(strict_types=1);

namespace App\Services\Backup\Drive;

/**
 * One archive in the offsite folder.
 */
final readonly class DriveFile
{
    public function __construct(public string $id, public string $name, public int $sizeBytes) {}
}
