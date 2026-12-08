<?php

declare(strict_types=1);

namespace App\Services\Reconciliation\Checks;

use App\Contracts\ReconciliationCheck;
use App\Data\Reconciliation\Difference;
use App\Services\Invoicing\UninvoicedOrders;
use App\Settings\GeneralSettings;

/**
 * Daily report: a delivered order still without an issued sale document after the issue deadline (`invoicing.issue_deadline_days`,
 * DN-01). The finding reaches the alert recipients through the common reconciliation run; the value is the days past the deadline.
 */
final readonly class InvoiceDeadlineCheck implements ReconciliationCheck
{
    public const string KEY = 'invoice_deadline';

    public function __construct(private UninvoicedOrders $uninvoiced, private GeneralSettings $general) {}

    public function key(): string
    {
        return self::KEY;
    }

    public function differences(): array
    {
        $differences = [];

        foreach ($this->uninvoiced->oldestDeliveryFirst()->get() as $order) {
            $deliveredAt = $order->getAttribute('delivered_at');
            $daysLeft = $this->uninvoiced->daysLeft(is_string($deliveredAt) ? $deliveredAt : null, $this->general->timezone);

            if ($daysLeft !== null && $daysLeft < 0) {
                $differences[] = new Difference('order:'.$order->public_id, 'invoice_deadline_passed', 0, -$daysLeft);
            }
        }

        return $differences;
    }
}
