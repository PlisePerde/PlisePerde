<?php

declare(strict_types=1);

namespace App\Data\Production;

use Carbon\CarbonImmutable;

/**
 * Where a batch of units lands on the production calendar.
 */
final readonly class ProductionPlan
{
    /**
     * @param  array<string, int>  $allocations  Y-m-d => units produced that day
     */
    public function __construct(public CarbonImmutable $start, public CarbonImmutable $end, public array $allocations) {}
}
