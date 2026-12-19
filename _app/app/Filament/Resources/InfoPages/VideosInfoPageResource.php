<?php

declare(strict_types=1);

namespace App\Filament\Resources\InfoPages;

use App\Enums\InfoPageKey;
use App\Filament\Resources\InfoPages\Pages\EditVideosInfoPage;
use BackedEnum;
use Filament\Support\Icons\Heroicon;

/**
 * The video information page, opened from the Videos screen (spec 110); the videos themselves are the Videos screen.
 */
final class VideosInfoPageResource extends InfoPageResource
{
    #[\Override]
    protected static ?string $slug = 'info-video';

    /**
     * The page's texts are opened from the Videos screen's "Edit Page" button, so the menu has no second entry for it.
     */
    #[\Override]
    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function key(): InfoPageKey
    {
        return InfoPageKey::Videos;
    }

    public static function getPages(): array
    {
        return [
            'edit' => EditVideosInfoPage::route('/{record}/edit'),
        ];
    }

    protected static function icon(): BackedEnum
    {
        return Heroicon::OutlinedPlayCircle;
    }
}
