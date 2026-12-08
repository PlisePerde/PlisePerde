<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * What a cart discount that reaches an already discounted line is measured on (KMP-10): its price before the product discount or
 * what is left after it (`promotions.price_basis`).
 */
enum PromotionPriceBasis: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case ListPrice = 'list_price';
    case DiscountedPrice = 'discounted_price';

    public static function labelGroup(): string
    {
        return 'campaigns.price_bases';
    }
}
