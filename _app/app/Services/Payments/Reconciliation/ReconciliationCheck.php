<?php

declare(strict_types=1);

namespace App\Services\Payments\Reconciliation;

use App\Data\Payments\PaymentFinding;

/**
 * One read-only comparison of the payment records (ODM-48).
 */
interface ReconciliationCheck
{
    public function key(): string;

    /**
     * @return array{checked: int, findings: list<PaymentFinding>}
     */
    public function differences(): array;
}
