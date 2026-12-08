<?php

declare(strict_types=1);

namespace App\Services\Catalog\Listing;

/**
 * Robots and canonical rules of a category listing (LST-07, LST-08; Q-74 proposed default: noindex + canonical to the plain category).
 * A filtered or sorted address is a view of the category, not a page: noindex, follow, canonical = the category.
 * Only the page parameter alone is indexable, with its own canonical.
 */
final readonly class ListingSeo
{
    public function __construct(private ListingParams $listingParams) {}

    public function robots(ListingState $state): string
    {
        return $state->hasFilters() || ! $state->isDefaultSort() ? 'noindex, follow' : 'index, follow';
    }

    public function canonical(string $categoryUrl, ListingState $state, string $locale): string
    {
        if ($state->hasFilters() || ! $state->isDefaultSort() || $state->page === 1) {
            return $categoryUrl;
        }

        return $categoryUrl.'?'.http_build_query($this->listingParams->query(new ListingState(page: $state->page), $locale));
    }
}
