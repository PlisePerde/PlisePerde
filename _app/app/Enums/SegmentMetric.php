<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * What a customer segment condition measures (`segment_conditions.metric`).
 */
enum SegmentMetric: string
{
    use ListsValues;

    case FirstOrder = 'first_order';
    case OrderCount = 'order_count';
    case TotalSpentMinor = 'total_spent_minor';
    case LastOrderDaysAgo = 'last_order_days_ago';
    case CustomerGroup = 'customer_group';
    case HasConsent = 'has_consent';

    /**
     * Whether the condition counts inside a window of days (an order count or spend over the last N days).
     */
    public function isWindowed(): bool
    {
        return $this === self::OrderCount || $this === self::TotalSpentMinor;
    }

    /**
     * Yes/no measures: the value is 0 or 1 and only equality means anything.
     */
    public function isFlag(): bool
    {
        return $this === self::FirstOrder || $this === self::HasConsent;
    }

    /**
     * The comparison operators that mean something for this measure (a group id is only ever equal, days only ever above or below).
     *
     * @return list<string>
     */
    public function operators(): array
    {
        return match ($this) {
            self::FirstOrder, self::HasConsent, self::CustomerGroup => ['eq'],
            self::LastOrderDaysAgo => ['gte', 'lte'],
            self::OrderCount, self::TotalSpentMinor => ['eq', 'gte', 'lte'],
        };
    }
}
