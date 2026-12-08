<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a verified capture could not pay its order and has to be returned (ODM-25, ODM-26, ODM-14).
 */
enum CaptureMismatch: string
{
    /** The order was cancelled or its payment window closed before the money arrived. */
    case OrderClosed = 'order_closed';

    /** The order had already been paid by another capture. */
    case AlreadyPaid = 'already_paid';

    /** The provider took a different amount than the order total. */
    case AmountMismatch = 'amount_mismatch';

    public function refundReason(): RefundReason
    {
        return $this === self::AlreadyPaid ? RefundReason::DuplicateCapture : RefundReason::LatePaymentCompensation;
    }
}
