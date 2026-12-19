<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Services\Cache\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * The categories of a product as campaign targeting sees them, read once per request however many price blocks ask.
 */
final readonly class ProductCategoryIds
{
    public function __construct(private RequestMemo $memo) {}

    /**
     * @return list<int>
     */
    public function of(int $productId): array
    {
        return $this->memo->remember($this->key($productId), static fn (): array => array_values(DB::table('category_product')->where('product_id', $productId)->pluck('category_id')->map(static fn (mixed $id): int => (int) $id)->all()));
    }

    /**
     * Keeps the categories a list already read, so asking for each of its products costs no query.
     *
     * @param  list<int>  $categoryIds
     */
    public function prime(int $productId, array $categoryIds): void
    {
        $this->memo->remember($this->key($productId), static fn (): array => $categoryIds);
    }

    /**
     * Reads the categories of a whole list with one query.
     *
     * @param  list<int>  $productIds
     */
    public function primeMany(array $productIds): void
    {
        $missing = array_values(array_filter($productIds, fn (int $id): bool => ! $this->memo->has($this->key($id))));

        if ($missing === []) {
            return;
        }

        $found = array_fill_keys($missing, []);

        foreach (DB::table('category_product')->whereIn('product_id', $missing)->get(['product_id', 'category_id']) as $row) {
            $found[(int) $row->product_id][] = (int) $row->category_id;
        }

        foreach ($found as $productId => $categoryIds) {
            $this->prime($productId, $categoryIds);
        }
    }

    private function key(int $productId): string
    {
        return 'product-categories:'.$productId;
    }
}
