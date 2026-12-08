<?php

declare(strict_types=1);

namespace App\Services\Operations\Health;

use App\Contracts\DiskUsageReader;

final class DiskUsage implements DiskUsageReader
{
    /**
     * Null when the host does not answer.
     */
    public function usedPercent(): ?int
    {
        $path = base_path();
        $total = disk_total_space($path);
        $free = disk_free_space($path);

        return $total === false || $free === false || $total <= 0 ? null : (int) round((1 - $free / $total) * 100);
    }
}
