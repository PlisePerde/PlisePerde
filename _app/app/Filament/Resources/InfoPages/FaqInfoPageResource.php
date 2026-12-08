<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditFaqInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The faq information page, edited at once from its menu entry (spec 087).
 */
final class FaqInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-faq';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Faq;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditFaqInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedDocumentText;
    }
}
