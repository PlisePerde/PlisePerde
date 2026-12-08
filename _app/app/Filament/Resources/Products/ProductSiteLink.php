<?php

declare(strict_types=1);

namespace App\Filament\Resources\Products;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Localization\Locales;
use App\Services\Routing\ContentUrl;
use App\Services\Routing\SlugRegistry;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Opens the published product page of the default language in a new tab (docs/06-panels/blueprints/admin-catalog.md, AI-06).
 */
final class ProductSiteLink
{
    public static function action(): Action
    {
        return Action::make('viewOnSite')->label(__('order_ops.catalog.view_on_site'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
            ->visible(static fn (Product $record): bool => $record->status === PublicationStatus::Published && self::url($record) !== null)
            ->url(static fn (Product $record): ?string => self::url($record), shouldOpenInNewTab: true);
    }

    private static function url(Product $record): ?string
    {
        $locale = app(Locales::class)->default()->code;
        $slug = app(SlugRegistry::class)->slugOf($record, $locale);

        return $slug === null || $slug === '' ? null : app(ContentUrl::class)->path($slug, $locale);
    }
}
