<?php

declare(strict_types=1);

namespace App\Enums;

enum PriceHistorySource: string
{
    case BaseChange = 'base_change';
    case PromotionStart = 'promotion_start';
    case PromotionEnd = 'promotion_end';
    case FxChange = 'fx_change';
}
