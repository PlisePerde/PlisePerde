<?php

declare(strict_types=1);

namespace App\Services\Store;

use App\Enums\PublicationStatus;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

/**
 * The products an editor picked to show with another one (U-09), in the picked order; only published ones, never itself.
 */
final readonly class CuratedProducts
{
    public const string RELATED = 'related';

    public const string COMPLEMENTARY = 'complementary';

    /**
     * @return Collection<int, Product>
     */
    public function of(Product $product, string $kind): Collection
    {
        $ids = array_values(array_diff(array_map(intval(...), (array) ($product->curation[$kind] ?? [])), [$product->id]));

        if ($ids === []) {
            return new Collection;
        }

        $order = array_flip($ids);

        return Product::query()->whereIn('id', $ids)->where('status', PublicationStatus::Published)->get()
            ->sortBy(static fn (Product $picked): int => $order[$picked->id])->values();
    }
}
