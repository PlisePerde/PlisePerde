<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

use App\Models\Category;

/**
 * What the stock, sale and rating choices of the panel would leave (LST-22, spec 096). Each count keeps every other filter and
 * replaces only its own limit, so a picked flag counts what it shows now. A choice that keeps every product or none narrows
 * nothing and is not drawn, unless it is picked.
 */
final readonly class ListingFlagCounts
{
    public function __construct(private ListingCatalog $catalog, private ListingQuery $query) {}

    /**
     * @param  list<int>  $thresholds  the "N stars and up" choices
     * @return array{stock: bool, stock_count: int, sale: bool, sale_count: int, ratings: array<int, array{show: bool, count: int}>}
     */
    public function for(Category $category, string $locale, ListingState $state, array $thresholds): array
    {
        $snapshot = $this->catalog->snapshot($category, $locale);
        $count = fn (ListingState $changed): int => count($this->query->run($snapshot, $changed));
        $ratings = [];
        $unrated = $count($state->withFlags($state->inStock, $state->onSale, 0));

        foreach ($thresholds as $stars) {
            $rated = $count($state->withFlags($state->inStock, $state->onSale, $stars));
            $ratings[$stars] = ['show' => $this->narrows($state->minRating === $stars, $rated, $unrated), 'count' => $rated];
        }

        $stock = $count($state->withFlags(true, $state->onSale, $state->minRating));
        $sale = $count($state->withFlags($state->inStock, true, $state->minRating));

        return [
            'stock' => $this->narrows($state->inStock, $stock, $count($state->withFlags(false, $state->onSale, $state->minRating))),
            'stock_count' => $stock,
            'sale' => $this->narrows($state->onSale, $sale, $count($state->withFlags($state->inStock, false, $state->minRating))),
            'sale_count' => $sale,
            'ratings' => $ratings,
        ];
    }

    /**
     * Whether a choice belongs in the panel: picked, or it changes the list without emptying it.
     */
    public function narrows(bool $picked, int $count, int $without): bool
    {
        return $picked || ($count > 0 && $count < $without);
    }
}
