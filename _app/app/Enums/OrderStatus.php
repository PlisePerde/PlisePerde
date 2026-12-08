<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasLabel
{
    use HasTranslatedLabel;
    case PendingPayment = 'pending_payment';
    case Placed = 'placed';
    case InProduction = 'in_production';
    case QualityCheck = 'quality_check';
    case Packed = 'packed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Statuses reachable from this one (docs/03-domain/orders.md SPR-05); the panel follows the same table.
     *
     * @return list<self>
     */
    public function next(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Placed, self::Cancelled],
            self::Placed => [self::InProduction, self::Packed, self::Cancelled],
            self::InProduction => [self::QualityCheck, self::Cancelled],
            self::QualityCheck => [self::Packed, self::Cancelled],
            self::Packed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            self::Delivered => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    /**
     * The statuses of an order the customer holds: the ones from which a return, a service request or a review can start.
     *
     * @return list<string>
     */
    public static function receivedValues(): array
    {
        return [self::Delivered->value, self::Completed->value];
    }

    /**
     * The statuses of an order that counts as sold: paid and not cancelled (sales reports, customer segments, customer totals).
     *
     * @return list<string>
     */
    public static function soldValues(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(self::cases(), static fn (self $status): bool => $status !== self::PendingPayment && $status !== self::Cancelled),
        ));
    }

    /**
     * The statuses nothing follows: the order is closed for good.
     *
     * @return list<string>
     */
    public static function finalValues(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(self::cases(), static fn (self $status): bool => $status->next() === []),
        ));
    }

    /**
     * The statuses of an order that still waits for the workshop: material shortages are only covered for these.
     *
     * @return list<string>
     */
    public static function unpackedValues(): array
    {
        return [self::PendingPayment->value, self::Placed->value, self::InProduction->value, self::QualityCheck->value];
    }

    /**
     * Paid orders that can still be cancelled: a cancellation request waits for a decision only in these.
     *
     * @return list<string>
     */
    public static function paidCancellableValues(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(self::cases(), static fn (self $status): bool => $status !== self::PendingPayment && $status->canMoveTo(self::Cancelled)),
        ));
    }

    public function canMoveTo(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    public static function labelGroup(): string
    {
        return 'admin.orders.statuses';
    }
}
