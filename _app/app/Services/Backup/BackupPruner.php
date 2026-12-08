<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;

/**
 * Applies the retention rule per type and destination (BCK-04; user decision 27.11.2026): the newest
 * `settings: backup.retention_count` archives stay, every older one is deleted.
 */
final readonly class BackupPruner
{
    public function __construct(private BackupConfig $config, private BackupDestinations $destinations) {}

    /**
     * @return int number of deleted archives
     */
    public function prune(): int
    {
        $deleted = 0;

        foreach (BackupType::cases() as $type) {
            $deleted += $this->pruneType($type);
        }

        return $deleted;
    }

    /**
     * @return int number of deleted archives of this type
     */
    public function pruneType(BackupType $type): int
    {
        $deleted = 0;

        foreach ($this->config->destinations() as $destination) {
            foreach (array_slice($this->destinations->list($type, $destination), $this->config->retentionCount()) as $file) {
                $this->destinations->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }
}
