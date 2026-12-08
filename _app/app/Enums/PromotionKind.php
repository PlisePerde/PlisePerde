<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\ListsValues;

/**
 * How a promotion applies (`promotions.kind`): by itself or with a typed coupon code; the database CHECK lists the same values.
 */
enum PromotionKind: string
{
    use ListsValues;

    case Automatic = 'automatic';
    case Code = 'code';
}
