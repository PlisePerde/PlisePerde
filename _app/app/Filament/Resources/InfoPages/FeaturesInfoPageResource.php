<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditFeaturesInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The features information page, edited at once from its menu entry (spec 087).
 */
final class FeaturesInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-feature';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Features;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditFeaturesInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedSparkles;
    }
}
