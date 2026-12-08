<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use App\Models\Product;
use App\Services\Merchant\MerchantFeeds;
use App\Services\Pricing\PriceHistoryRecorder;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * One version raise and one price history reading per product, however many price rows change together. Outside `collect()` every
 * change is applied at once; inside it (a bulk price change writes hundreds of cells of one product) the products are remembered
 * and applied when the outermost call returns, still inside the caller's transaction (SCT-03). A failed call applies nothing:
 * its transaction rolls the price rows back too.
 */
#[Scoped]
final class PriceVersionBatch
{
    private int $depth = 0;

    /** @var array<int, int> product id => product id */
    private array $pending = [];

    public function __construct(private readonly PriceVersion $version, private readonly PriceHistoryRecorder $history) {}

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $writes
     * @return TValue
     */
    public function collect(Closure $writes): mixed
    {
        $this->depth++;

        try {
            $result = $writes();
        } catch (\Throwable $exception) {
            if (--$this->depth === 0) {
                $this->pending = [];
            }

            throw $exception;
        }

        if (--$this->depth === 0) {
            $pending = array_values($this->pending);
            $this->pending = [];
            $this->apply($pending);
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $productIds  ids that are not positive belong to a row whose parent is gone and are ignored
     */
    public function touch(array $productIds): void
    {
        $productIds = array_values(array_unique(array_filter($productIds, static fn (int $id): bool => $id > 0)));

        if ($this->depth === 0) {
            $this->apply($productIds);

            return;
        }

        foreach ($productIds as $id) {
            $this->pending[$id] = $id;
        }
    }

    /**
     * @param  list<int>  $productIds
     */
    private function apply(array $productIds): void
    {
        if ($productIds === []) {
            return;
        }

        $this->version->bumpMany($productIds);
        app(MerchantFeeds::class)->queue();

        foreach (Product::query()->whereKey($productIds)->where('status', PublicationStatus::Published)->orderBy('id')->get() as $product) {
            $this->history->record($product);
        }
    }
}
