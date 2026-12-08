<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\SizeFormatter;
use App\Services\Regions\BaseCurrency;
use App\ValueObjects\Money;

/**
 * The removable chips of a listing's active filters, written in the page language (listing-filters.md §3).
 */
final readonly class ListingChips
{
    /** Shown in the price chip when no upper price is chosen. */
    private const string NO_UPPER_LIMIT = '∞';

    public function __construct(private MoneyFormatter $money, private BaseCurrency $currency, private SizeFormatter $sizes) {}

    /**
     * @param  array<string, list<array{value: string, label: string, selected: bool}>>  $facets
     * @return list<array{label: string, key: string, value: string}>
     */
    public function for(ListingState $state, array $facets, string $locale): array
    {
        $chips = [];

        foreach ($facets as $facet => $values) {
            foreach ($values as $value) {
                if ($value['selected']) {
                    $chips[] = ['label' => $value['label'], 'key' => $facet, 'value' => $value['value']];
                }
            }
        }

        if ($state->minMinor !== null || $state->maxMinor !== null) {
            $money = fn (int $minor): string => $this->money->format(Money::ofMinor($minor, $this->currency->code(), 2), $locale);
            $chips[] = ['label' => (string) __('listing.price_chip', ['min' => $money($state->minMinor ?? 0), 'max' => $state->maxMinor === null ? self::NO_UPPER_LIMIT : $money($state->maxMinor)], $locale), 'key' => 'price', 'value' => ''];
        }

        $flags = [['stock', $state->inStock, 'in_stock'], ['sale', $state->onSale, 'on_sale']];

        foreach ($flags as [$key, $active, $label]) {
            if ($active) {
                $chips[] = ['label' => (string) __('listing.'.$label, [], $locale), 'key' => $key, 'value' => ''];
            }
        }

        if ($state->minRating > 0) {
            $chips[] = ['label' => trans_choice('listing.rating_from', $state->minRating, ['stars' => $state->minRating], $locale), 'key' => 'rating', 'value' => ''];
        }

        if ($state->widthMm !== null || $state->heightMm !== null) {
            $parts = array_values(array_map(fn (int $mm): string => $this->sizes->centimetres($mm, $locale), array_filter([$state->widthMm, $state->heightMm], is_int(...))));
            $chips[] = ['label' => isset($parts[1]) ? $this->sizes->join($parts[0], $parts[1], $locale) : implode('', $parts), 'key' => 'size', 'value' => ''];
        }

        return $chips;
    }
}
