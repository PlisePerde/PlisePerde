<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Services\Cache\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * The warranty terms a product gets from the categories it is in (R-02): the fallback for a component that neither the product nor
 * one of its options has a term for. A product in several categories gets the longest term of each component.
 */
final readonly class CategoryWarranty
{
    public function __construct(private RequestMemo $memo) {}

    /**
     * @return array<string, int> component key => months
     */
    public function monthsFor(int $productId): array
    {
        // The product page, its structured data and the extras panel all ask for the same product: one read for the request.
        return $this->memo->remember('category-warranty:'.$productId, fn (): array => $this->read($productId));
    }

    /**
     * @return array<string, int>
     */
    private function read(int $productId): array
    {
        return array_map(intval(...), DB::table('warranty_policies as w')
            ->join('category_product as c', 'c.category_id', '=', 'w.category_id')
            ->where('c.product_id', $productId)->where('w.is_active', true)
            ->selectRaw('w.component_key, max(w.warranty_months) as months')->groupBy('w.component_key')->pluck('months', 'component_key')->all());
    }
}
