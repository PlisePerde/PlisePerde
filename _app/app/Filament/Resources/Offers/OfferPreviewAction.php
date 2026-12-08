<?php

declare(strict_types=1);

namespace App\Filament\Resources\Offers;

use App\Data\Offers\OfferContext;
use App\Filament\Support\CatalogOptions;
use App\Services\Localization\Locales;
use App\Services\Offers\OfferService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;

/**
 * What a visitor would be offered on one placement for one product, from the storefront's own selection; nothing is
 * counted as shown (BI-03).
 */
final class OfferPreviewAction
{
    public static function make(): Action
    {
        return Action::make('preview')
            ->label(__('order_ops.offer.preview'))
            ->color('gray')
            ->visible(static fn (): bool => OfferResource::canViewAny())
            ->modalSubmitAction(false)
            ->schema([
                Select::make('placement')->label(__('admin.offers.placement'))->live()->default(OfferService::PLACEMENT_CART)->options(static fn (): array => (array) __('admin.offers.placements')),
                Select::make('product_id')->label(__('order_ops.offer.product_in_play'))->searchable()->live()
                    ->options(static fn (): array => CatalogOptions::products(''))->getSearchResultsUsing(static fn (string $search): array => CatalogOptions::products($search))
                    ->getOptionLabelUsing(static fn (mixed $value): ?string => CatalogOptions::productLabel($value)),
                TextEntry::make('shown')->label(__('order_ops.offer.shown'))->listWithLineBreaks()->placeholder(__('order_ops.offer.nothing'))
                    ->state(static fn (Get $get): array => is_numeric($get('product_id')) && is_string($get('placement'))
                        ? array_column(app(OfferService::class)->forContext(new OfferContext($get('placement'), [(int) $get('product_id')]), app(Locales::class)->default()->code), 'title')
                        : []),
            ]);
    }
}
