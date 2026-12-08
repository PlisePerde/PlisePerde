<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Services\Catalog\Listing\ListingParams;
use App\Services\Catalog\Listing\ListingState;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\BaseCurrency;
use App\Services\Routing\StorePages;
use App\ValueObjects\Money;

/**
 * The applied filters of a search as removable chips (spec 064): every chip is a plain address of the same search without
 * that one filter, so removing works without scripts and the back button returns to it.
 */
final readonly class SearchChips
{
    /** Shown in the price chip when no upper price is chosen. */
    private const string NO_UPPER_LIMIT = '∞';

    public function __construct(private ListingParams $params, private StorePages $pages, private MoneyFormatter $money, private BaseCurrency $currency) {}

    /**
     * @param  array{state: ListingState, category: string, categories: array<string, string>, colours: array<string, string>}  $filters
     * @return list<array{key: string, label: string, url: string}>
     */
    public function for(array $filters, string $query, string $categoryParam, string $locale): array
    {
        $state = $filters['state'];
        $address = ['q' => $query];

        if ($filters['category'] !== '') {
            $address[$categoryParam] = $filters['category'];
        }

        $address += $this->params->query($state, $locale);
        $without = (fn (array $keys, array $replace = []): string => $this->pages->url('search', array_filter(array_replace(array_diff_key($address, array_flip($keys)), $replace), static fn (string $value): bool => $value !== '')));
        $chips = [];

        if ($filters['category'] !== '') {
            $chips[] = ['key' => 'category', 'label' => $filters['categories'][$filters['category']], 'url' => $without([$categoryParam])];
        }

        $colourName = $this->params->name('color', $locale);
        $colours = $state->selected('color');

        foreach ($colours as $colour) {
            $chips[] = ['key' => 'color', 'label' => $filters['colours'][$colour] ?? $colour, 'url' => $without([$colourName], [$colourName => implode(',', array_diff($colours, [$colour]))])];
        }

        if ($state->minMinor !== null || $state->maxMinor !== null) {
            $price = fn (int $minor): string => $this->money->format(Money::ofMinor($minor, $this->currency->code(), 2), $locale);
            $chips[] = ['key' => 'price', 'label' => (string) __('listing.price_chip', ['min' => $price($state->minMinor ?? 0), 'max' => $state->maxMinor === null ? self::NO_UPPER_LIMIT : $price($state->maxMinor)], $locale), 'url' => $without([$this->params->name('min', $locale), $this->params->name('max', $locale)])];
        }

        if ($state->inStock) {
            $chips[] = ['key' => 'stock', 'label' => (string) __('listing.in_stock', [], $locale), 'url' => $without([$this->params->name('stock', $locale)])];
        }

        return $chips;
    }
}
