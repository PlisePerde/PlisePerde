<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditReviewsInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The reviews information page, edited at once from its menu entry (spec 087).
 */
final class ReviewsInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-review';

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Reviews;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditReviewsInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedChatBubbleLeftRight;
    }
}
