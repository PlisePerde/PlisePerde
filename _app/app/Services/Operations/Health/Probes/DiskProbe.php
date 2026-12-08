<?php

declare(strict_types=1);

namespace App\Services\Operations\Health\Probes;

use App\Contracts\DiskUsageReader;
use App\Contracts\HealthProbe;
use App\Services\Operations\Health\HealthFinding;
use App\Services\Operations\Health\Threshold;

/**
 * M18: used share of the disk the application lives on.
 */
final readonly class DiskProbe implements HealthProbe
{
    public function __construct(private DiskUsageReader $disk) {}

    public function needsDatabase(): bool
    {
        return false;
    }

    public function findings(): array
    {
        $used = $this->disk->usedPercent();
        $finding = $used === null ? null : Threshold::above('disk_percent')->judge($used, 'M18', HealthFinding::P1, 'Disk usage is :value% (limit :limit%).');

        return $finding instanceof HealthFinding ? [$finding] : [];
    }
}
