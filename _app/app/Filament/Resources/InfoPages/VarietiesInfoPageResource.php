<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditVarietiesInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The varieties information page, edited at once from its menu entry (spec 087).
 */
final class VarietiesInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-variety';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Varieties;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditVarietiesInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedSquares2x2;
    }
}
