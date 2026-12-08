<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The stage of the fixed order a line discount belongs to (KMP-15): product discounts first, then cart discounts; free shipping last.
 */
enum PromotionLevel: string
{
    case Product = 'product';
    case Cart = 'cart';
}
