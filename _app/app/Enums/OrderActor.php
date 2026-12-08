<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * Who a row of `order_status_history` names (`actor_type`); the database CHECK lists the same values.
 */
enum OrderActor: string
{
    use ListsValues;

    case System = 'system';
    case Customer = 'customer';
    case Admin = 'admin';
    case Provider = 'provider';
    case Carrier = 'carrier';
}
