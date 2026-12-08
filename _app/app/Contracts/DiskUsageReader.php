<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * Used share of the disk the application lives on.
 */
interface DiskUsageReader
{
    /**
     * Null when the host does not answer.
     */
    public function usedPercent(): ?int;
}
