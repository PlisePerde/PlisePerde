<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Product;
use App\Services\Cache\CacheVersions;
use App\Services\Catalog\Listing\ListingCatalog;

/**
 * Every price-affecting change raises products.price_version in the same transaction (SCT-03);
 * checkout compares the version it priced against and asks for confirmation when it moved.
 */
final readonly class PriceVersion
{
    public function __construct(private CacheVersions $versions) {}

    public function bump(int $productId): void
    {
        $this->bumpMany([$productId]);
    }

    /**
     * @param  list<int>  $productIds
     */
    public function bumpMany(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        Product::query()->whereKey($productIds)->increment('price_version');
        // The increment is a plain query without model events, so the stored pages and listing snapshots are orphaned here (ONB-09).
        $this->versions->bumpAfterCommit(ListingCatalog::CACHE_GROUP, CacheVersions::PRICE);
    }

    public function current(int $productId): int
    {
        return (int) Product::query()->whereKey($productId)->value('price_version');
    }
}
