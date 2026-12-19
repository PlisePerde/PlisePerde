<?php

declare(strict_types=1);

namespace App\Filament\Pages\Seo;

use BackedEnum;
use Filament\Support\Icons\Heroicon;

final class SeoComparePage extends SeoStorePageWithText
{
    #[\Override]
    protected static ?string $slug = 'seo-page-compare';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static function page(): string
    {
        return 'compare';
    }
}
