<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The sales channels a coupon or campaign can be limited to (`channel` targeting): the storefront is an order
 * source (OrderSource), the dealer channel is the B2B price list.
 */
enum PromotionChannel: string
{
    case Storefront = 'storefront';
    case B2b = 'b2b';
}
