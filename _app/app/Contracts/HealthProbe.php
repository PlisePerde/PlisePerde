<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Operations\Health\HealthFinding;

/**
 * One group of measurements of monitoring.md section 3. A probe only reads; routing the findings is the alerter's job.
 */
interface HealthProbe
{
    /**
     * @return list<HealthFinding>
     */
    public function findings(): array;

    /**
     * False for the few probes that must run while the database is down.
     */
    public function needsDatabase(): bool;
}
