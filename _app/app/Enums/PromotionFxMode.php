<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use App\Enums\Concerns\ListsValues;
use Filament\Support\Contracts\HasLabel;

/**
 * How a campaign reaches a cart in a currency other than the base one (`promotions.fixed_amount_fx_mode`, KMP-05): with amounts typed
 * per currency or by converting the base currency amounts with the exchange rate. No value means it does not reach such carts (SMK-14).
 */
enum PromotionFxMode: string implements HasLabel
{
    use HasTranslatedLabel;
    use ListsValues;

    case Explicit = 'explicit';
    case ConvertFromBase = 'convert_from_try';

    public static function labelGroup(): string
    {
        return 'campaigns.fx_modes';
    }
}
