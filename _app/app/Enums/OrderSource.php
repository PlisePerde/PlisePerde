<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where an order was placed (`orders.source`, SCO-05, SPR-30); the database CHECK lists the same values.
 */
enum OrderSource: string
{
    case Storefront = 'storefront';
    case Exchange = 'exchange';

    /**
     * Who the creation row of `order_status_history` names: an exchange order staff place is `admin`, the rest
     * (storefront checkout) is the customer's own act.
     */
    public function historyActor(): OrderActor
    {
        return match ($this) {
            self::Exchange => OrderActor::Admin,
            self::Storefront => OrderActor::Customer,
        };
    }
}
