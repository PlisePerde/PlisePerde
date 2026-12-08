<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * Whether an address or invoice party is a private person or a company; the stored value of `customer_type` on order and address-book rows.
 */
enum CustomerType: string
{
    use ListsValues;

    case Individual = 'individual';
    case Corporate = 'corporate';

    public static function fromCorporate(bool $corporate): self
    {
        return $corporate ? self::Corporate : self::Individual;
    }
}
