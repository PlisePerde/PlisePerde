<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The reason code recorded with every step of a return (IAD-23), so the history says why a status changed, not only when.
 */
enum ReturnTransitionReason: string
{
    case Opened = 'opened';
    case ReviewStarted = 'review_started';
    case CustomerReplied = 'customer_replied';
    case InformationRequested = 'information_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case ShipmentExpected = 'shipment_expected';
    case Received = 'received';
    case ResolvedWithoutPickup = 'resolved_without_pickup';
    case Inspected = 'inspected';
    case RefundStarted = 'refund_started';
    case RefundConfirmed = 'refund_confirmed';
    case Exchanged = 'exchanged';
    case CancelledByCustomer = 'cancelled_by_customer';
    case NotShipped = 'not_shipped';
    case Closed = 'closed';

    public static function for(ReturnStatus $from, ReturnStatus $to): self
    {
        return match ($to) {
            ReturnStatus::UnderReview => $from === ReturnStatus::InfoRequested ? self::CustomerReplied : self::ReviewStarted,
            ReturnStatus::InfoRequested => self::InformationRequested,
            ReturnStatus::Approved => self::Approved,
            ReturnStatus::Rejected => self::Rejected,
            ReturnStatus::AwaitingShipment => self::ShipmentExpected,
            ReturnStatus::Received => $from === ReturnStatus::Approved ? self::ResolvedWithoutPickup : self::Received,
            ReturnStatus::Inspected => self::Inspected,
            ReturnStatus::RefundPending => self::RefundStarted,
            ReturnStatus::Refunded => self::RefundConfirmed,
            ReturnStatus::Exchanged => self::Exchanged,
            ReturnStatus::CancelledByCustomer => self::CancelledByCustomer,
            ReturnStatus::Closed => $from === ReturnStatus::AwaitingShipment ? self::NotShipped : self::Closed,
            ReturnStatus::Requested => self::Opened,
        };
    }
}
