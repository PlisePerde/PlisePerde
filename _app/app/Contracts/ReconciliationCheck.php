<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Reconciliation\Difference;

/**
 * One report of monitoring.md section 4. A check only reads: the correction is a separate, reasoned operation (MON-07, SSY-09).
 */
interface ReconciliationCheck
{
    public function key(): string;

    /**
     * @return list<Difference> every difference that exists now
     */
    public function differences(): array;
}
