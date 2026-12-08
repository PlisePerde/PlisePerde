<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditPriceCalculatorInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The price-calculator information page, edited at once from its menu entry (spec 087).
 */
final class PriceCalculatorInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-price-calculator';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::PriceCalculator;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditPriceCalculatorInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedCalculator;
    }
}
