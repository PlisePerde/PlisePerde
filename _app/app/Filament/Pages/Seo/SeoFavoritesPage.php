<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoFavoritesPage extends SeoStorePageWithText
{
    #[\Override]
    protected static ?string $slug = 'seo-page-favorites';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static function page(): string
    {
        return 'favorites';
    }
}
