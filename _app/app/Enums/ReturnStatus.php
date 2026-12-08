<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Review path of a return request (`returns.status`, docs/03-domain/returns-warranty.md §2).
 */
enum ReturnStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    case Requested = 'requested';
    case UnderReview = 'under_review';
    case InfoRequested = 'info_requested';
    case Approved = 'approved';
    case AwaitingShipment = 'awaiting_shipment';
    case Received = 'received';
    case Inspected = 'inspected';
    case RefundPending = 'refund_pending';
    case Refunded = 'refunded';
    case Exchanged = 'exchanged';
    case Rejected = 'rejected';
    case CancelledByCustomer = 'cancelled_by_customer';
    case Closed = 'closed';

    /**
     * The states a request may move to from this one.
     *
     * @return list<self>
     */
    public function moves(): array
    {
        return match ($this) {
            self::Requested => [self::UnderReview, self::CancelledByCustomer],
            self::UnderReview => [self::InfoRequested, self::Approved, self::Rejected, self::CancelledByCustomer],
            self::InfoRequested => [self::UnderReview, self::CancelledByCustomer],
            self::Approved => [self::AwaitingShipment, self::Received],
            // Closing from here is the "parcel never sent" path, guarded by ReturnShipmentWait (shipment_wait_days). The refund starts
            // from here only for a withdrawal with proof of shipment (ReturnShipmentProof, enforced by ReturnReview).
            self::AwaitingShipment => [self::Received, self::RefundPending, self::CancelledByCustomer, self::Closed],
            self::Received => [self::Inspected],
            self::Inspected => [self::RefundPending, self::Exchanged, self::Closed],
            self::RefundPending => [self::Refunded],
            self::Refunded, self::Exchanged, self::Rejected, self::CancelledByCustomer => [self::Closed],
            self::Closed => [],
        };
    }

    /**
     * Values of the states a request can no longer leave in practice (nothing is left for the member to do).
     *
     * @return list<string>
     */
    public static function finishedValues(): array
    {
        return [self::Rejected->value, self::Refunded->value, self::Exchanged->value, self::CancelledByCustomer->value, self::Closed->value];
    }

    /**
     * Moves that need a note the customer will see (IAD-24).
     */
    public function needsNote(): bool
    {
        return in_array($this, [self::Rejected, self::InfoRequested], true);
    }

    /**
     * Finished requests that no longer hold the returned quantity of a line (IAD-19): refused or withdrawn by the customer.
     */
    public function releasesLine(): bool
    {
        return in_array($this, [self::Rejected, self::CancelledByCustomer], true);
    }

    public static function labelGroup(): string
    {
        return 'customer.returns.statuses';
    }
}
