<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditModelsInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The models information page, edited at once from its menu entry (spec 087).
 */
final class ModelsInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-model';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Models;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditModelsInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedRectangleStack;
    }
}
