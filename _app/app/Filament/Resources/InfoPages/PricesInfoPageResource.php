<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditPricesInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The prices information page, edited at once from its menu entry (spec 087).
 */
final class PricesInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-price';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Prices;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditPricesInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedBanknotes;
    }
}
