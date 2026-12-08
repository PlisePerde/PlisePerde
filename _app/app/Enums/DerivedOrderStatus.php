<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Statuses that are shown but never stored (SPR-02, orders.md §2); App\Services\Orders\DerivedOrderStatusResolver derives them.
 */
enum DerivedOrderStatus: string
{
    case PartiallyShipped = 'partially_shipped';
    case Refunded = 'refunded';
    case PartiallyRefunded = 'partially_refunded';
    case PaymentExpired = 'payment_expired';

    public function label(?string $locale = null): string
    {
        return (string) __('order_page.derived.'.$this->value, [], $locale);
    }
}
