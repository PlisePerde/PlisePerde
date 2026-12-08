<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why money goes back (refunds.reason_code, docs/04-database/schema/payments.md §4).
 */
enum RefundReason: string
{
    case Return = 'return';
    case Cancellation = 'cancellation';
    case DuplicateCapture = 'duplicate_capture';
    case LatePaymentCompensation = 'late_payment_compensation';
    case Goodwill = 'goodwill';
    case MeasurementAdjustment = 'measurement_adjustment';
    case Overpayment = 'overpayment';

    /**
     * A compensation returns money that never became a sale, so no credit note is asked for.
     */
    public function isCompensation(): bool
    {
        return in_array($this, [self::DuplicateCapture, self::LatePaymentCompensation, self::Overpayment], true);
    }

    /**
     * The price drop after an on-site measurement carries its own credit document (cut with the decision), so the refund does not ask for a second one.
     */
    public function hasOwnCreditDocument(): bool
    {
        return $this === self::MeasurementAdjustment;
    }
}
