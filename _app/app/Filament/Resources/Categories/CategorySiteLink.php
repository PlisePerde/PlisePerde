<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories;

use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Opens the published category page of the default language in a new tab (docs/06-panels/blueprints/admin-catalog.md, AF-04).
 */
final class CategorySiteLink
{
    public static function action(): Action
    {
        return Action::make('viewOnSite')->label(__('order_ops.catalog.view_on_site'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
            ->visible(static fn (Category $record): bool => self::url($record) !== null)
            ->url(static fn (Category $record): ?string => self::url($record), shouldOpenInNewTab: true);
    }

    private static function url(Category $record): ?string
    {
        $locale = app(Locales::class)->default()->code;
        $slug = $record->translated('slug', $locale);

        return $record->status === PublicationStatus::Published && is_string($slug) && $slug !== '' ? app(ContentUrl::class)->path($slug, $locale) : null;
    }
}
