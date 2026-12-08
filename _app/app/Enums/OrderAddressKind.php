<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * Which address of an order a row is (`order_addresses.kind`); the database CHECK lists the same values.
 */
enum OrderAddressKind: string
{
    use ListsValues;

    case Shipping = 'shipping';
    case Billing = 'billing';
}
