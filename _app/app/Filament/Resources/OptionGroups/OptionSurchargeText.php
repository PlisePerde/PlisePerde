<?php

declare(strict_types=1);

namespace App\Filament\Resources\OptionGroups;

use App\Enums\PriceAdjustmentKind;
use App\Filament\Support\PanelMoney;
use App\Models\Option;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;

/**
 * What a value adds to the price, written the way staff read it: an amount, an amount per square metre or a percentage.
 */
final class OptionSurchargeText
{
    public static function of(Option $option): ?string
    {
        $kind = $option->price_adjustment_kind;
        $money = app(MoneyFormatter::class);

        if ($kind === PriceAdjustmentKind::None) {
            return null;
        }

        if ($kind === PriceAdjustmentKind::Percent) {
            $points = (int) $option->price_adjustment_bp;

            return ($points < 0 ? '−' : '+').$money->percent(abs($points), app()->getLocale());
        }

        $minor = (int) $option->price_adjustment_minor;
        $amount = ($minor < 0 ? '−' : '+').PanelMoney::format(abs($minor), app(BaseCurrency::class)->code());

        return $kind === PriceAdjustmentKind::PerArea ? $amount.' / m²' : $amount;
    }
}
