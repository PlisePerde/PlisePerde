<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;
use Carbon\CarbonImmutable;

/**
 * One archive found on one destination.
 */
final readonly class BackupFile
{
    public function __construct(
        public BackupType $type,
        public string $destination,
        public string $path,
        public int $sizeBytes,
        public CarbonImmutable $createdAt,
    ) {}
}
