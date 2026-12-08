<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support\Overview;

use App\Data\Media\ResponsiveImage;
use App\Services\Localization\MoneyFormatter;
use App\Services\Pricing\MemberStartingPrice;
use App\Services\Pricing\PriceDisplay;
use App\ValueObjects\Money;
use Filament\Actions\Action;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Icon;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * The newest products as picture cards, the whole card opening the product. The price reads as on the shop's cards: the member's
 * own price when their group has one (B2B-18), the size a starting price belongs to, and the VAT words (TCB-09).
 */
final readonly class ArrivalsSection
{
    /**
     * @param  list<array{productId: int, name: string, url: string, price: Money, compareAt: Money|null, size: string|null, image: ResponsiveImage|null}>  $arrivals
     */
    public static function make(array $arrivals): ?Section
    {
        if ($arrivals === []) {
            return null;
        }

        return Section::make(__('account_dashboard.arrivals.title'))->description(__('account_dashboard.arrivals.subtitle'))->schema([
            Grid::make(['default' => 2, 'lg' => count($arrivals) > 4 ? 5 : 4])->extraAttributes(['class' => 'account-products'])
                ->schema(array_map(self::card(...), $arrivals, array_keys($arrivals))),
        ]);
    }

    /**
     * @param  array{productId: int, name: string, url: string, price: Money, compareAt: Money|null, size: string|null, image: ResponsiveImage|null}  $card
     */
    private static function card(array $card, int $index): Group
    {
        $formatter = app(MoneyFormatter::class);
        $locale = app()->getLocale();
        $memberPrice = app(MemberStartingPrice::class)->for($card['productId']);
        $price = $memberPrice ?? $card['price'];
        $vatLine = app(PriceDisplay::class)->cardLine($card['productId'], $price);

        return Group::make(array_values(array_filter([
            self::picture($card['image'], $card['name']),
            Actions::make([Action::make('arrival_'.$index)->label($card['name'])->url($card['url'])->color('gray')->link()]),
            Text::make($formatter->format($price, $locale).($memberPrice === null && $card['compareAt'] !== null ? ' · '.__('store.old_price').' '.$formatter->format($card['compareAt'], $locale) : ''))->weight(FontWeight::SemiBold),
            $card['size'] === null ? null : Text::make(__('store.starting_from_size', ['size' => $card['size']]))->color('gray'),
            $memberPrice === null ? null : Text::make(__('store.cart.dealer_price'))->color('primary'),
            $vatLine === null ? null : Text::make($vatLine)->color('gray'),
        ])))->extraAttributes(['class' => 'account-product']);
    }

    private static function picture(?ResponsiveImage $image, string $name): Component
    {
        if (! $image instanceof ResponsiveImage) {
            return Group::make([Icon::make(Heroicon::OutlinedPhoto)->color('gray')])->extraAttributes(['class' => 'account-product-blank']);
        }

        // The theme gives the picture its square box; Filament would otherwise fix the height.
        return Image::make($image->url, $image->alt !== '' ? $image->alt : $name)->imageHeight('auto')->extraAttributes([
            'srcset' => $image->srcset,
            'sizes' => '(min-width: 1024px) 16rem, 45vw',
            'width' => $image->width,
            'height' => $image->height,
            'loading' => 'lazy',
            'decoding' => 'async',
        ]);
    }
}
