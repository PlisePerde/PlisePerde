<?php

declare(strict_types=1);

namespace App\Services\Search;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Catalog\Listing\ListingCatalog;
use App\Services\Catalog\Listing\ListingItem;
use App\Services\Pricing\PriceDisplay;
use Illuminate\Database\Eloquent\Collection;

/**
 * The card rows of search hits in their ranked order: the same rows the category listing builds (picture, starting price in
 * the visitor's region, stock, rating), read at answer time so nothing about a product is kept in a search index (ARA-12).
 * A customer-group price is never shown here: lists show one starting price to everyone (LST-15a, B2B-19, ARA-50).
 */
final readonly class SearchProductCards
{
    public function __construct(private ListingCatalog $listing, private PriceDisplay $display) {}

    /**
     * @param  list<int>  $productIds  in the order the cards must keep
     * @return list<ListingItem>
     */
    public function for(array $productIds, string $locale): array
    {
        if ($productIds === []) {
            return [];
        }

        $found = Product::query()->whereIn('id', $productIds)->where('status', PublicationStatus::Published)->get()->keyBy('id');
        $ordered = array_values(array_filter(array_map(static fn (int $id): ?Product => $found->get($id), $productIds)));

        return $this->listing->items(new Collection($ordered), $locale, $this->display->zone());
    }
}
