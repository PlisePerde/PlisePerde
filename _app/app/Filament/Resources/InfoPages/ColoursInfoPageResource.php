<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditColoursInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The colours information page, edited at once from its menu entry (spec 087).
 */
final class ColoursInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-colour';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Colours;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditColoursInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedSwatch;
    }
}
