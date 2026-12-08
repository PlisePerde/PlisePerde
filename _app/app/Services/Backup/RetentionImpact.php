<?php

declare(strict_types=1);

namespace App\Services\Backup;

use App\Enums\BackupType;
use Throwable;

/**
 * How many stored archives a smaller retention count would delete at the next cleanup (CK-03).
 */
final readonly class RetentionImpact
{
    public function __construct(private BackupConfig $config, private BackupDestinations $destinations) {}

    /**
     * @return int|null null when a destination cannot be listed just now
     */
    public function removedWith(int $count): ?int
    {
        $removed = 0;

        try {
            foreach (BackupType::cases() as $type) {
                foreach ($this->config->destinations() as $destination) {
                    $removed += max(0, count($this->destinations->list($type, $destination)) - max(1, $count));
                }
            }
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return $removed;
    }
}
