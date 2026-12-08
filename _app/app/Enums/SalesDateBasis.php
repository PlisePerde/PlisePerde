<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Which day a sale is written on in the sales report (CC-02): the day the order was made, or the day its payment was
 * accepted (`placed_at`: a verified card payment, an approved bank transfer or cash-on-delivery order).
 */
enum SalesDateBasis: string
{
    case OrderDate = 'order';
    case PaymentApproval = 'payment';

    public function column(): string
    {
        return match ($this) {
            self::OrderDate => 'created_at',
            self::PaymentApproval => 'placed_at',
        };
    }

    public static function fromFilter(mixed $value): self
    {
        return (is_string($value) ? self::tryFrom($value) : null) ?? self::OrderDate;
    }
}
