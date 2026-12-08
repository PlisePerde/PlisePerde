<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;

final readonly class BackupResult
{
    /**
     * @param  list<string>  $destinations
     */
    public function __construct(
        public BackupType $type,
        public string $name,
        public int $sizeBytes,
        public array $destinations,
        public bool $offsite,
        public float $seconds,
    ) {}
}
