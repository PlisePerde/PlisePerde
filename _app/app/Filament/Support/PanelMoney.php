<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Services\Localization\MoneyFormatter;

/**
 * An amount on a panel screen, written the way the shop writes money (`8.402,36 ₺`, ADR-0726); exports keep the technical `MinorUnits::withCurrency`.
 */
final class PanelMoney
{
    public static function format(int $minor, string $currencyCode): string
    {
        return app(MoneyFormatter::class)->formatMinor($minor, $currencyCode, app()->getLocale());
    }
}
