<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Enums\WarrantyComponent;
use App\Services\Cache\RequestMemo;
use Illuminate\Support\Facades\DB;

/**
 * The warranty the shop gives for one product, read from the active product-level warranty policies, then those of its categories (LEG-02-0115, R-02): one
 * period per component for the product page, and the shortest of them for the structured-data warranty promise.
 */
final readonly class ProductWarranty
{
    public function __construct(private RequestMemo $memo, private CategoryWarranty $categories) {}

    /**
     * @return list<array{component: WarrantyComponent, months: int}> in the order of the component list
     */
    public function for(int $productId): array
    {
        // The product page and its structured data both ask: one read for the request.
        return $this->memo->remember('product-warranty:'.$productId, fn (): array => $this->read($productId));
    }

    /**
     * @return list<array{component: WarrantyComponent, months: int}>
     */
    private function read(int $productId): array
    {
        $months = array_map(intval(...), DB::table('warranty_policies')->where('product_id', $productId)->where('is_active', true)
            ->selectRaw('component_key, max(warranty_months) as months')->groupBy('component_key')->pluck('months', 'component_key')->all());
        // A component the product has no term for takes the term of its categories (R-02).
        $months += $this->categories->monthsFor($productId);
        $rows = [];

        foreach (WarrantyComponent::cases() as $component) {
            if (isset($months[$component->value])) {
                $rows[] = ['component' => $component, 'months' => $months[$component->value]];
            }
        }

        return $rows;
    }

    /**
     * The period every component of the product has at least; null when no policy is defined.
     */
    public function shortestMonths(int $productId): ?int
    {
        $rows = $this->for($productId);

        return $rows === [] ? null : min(array_column($rows, 'months'));
    }
}
