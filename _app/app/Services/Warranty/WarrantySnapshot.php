<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Models\WarrantyPolicy;

/**
 * The warranty terms in force at order time, copied onto the order line so a later change of the policy never touches
 * an old order (IAD-63). A product level term replaces the option level term of the same component (IAD-61); a term of the
 * product's categories fills only the components left without either (R-02).
 */
final readonly class WarrantySnapshot
{
    public function __construct(private CategoryWarranty $categories) {}

    /**
     * @param  list<int>  $optionIds
     * @return list<array{component: string, months: int}>
     */
    public function for(int $productId, array $optionIds): array
    {
        $terms = $this->categories->monthsFor($productId);

        $policies = WarrantyPolicy::query()->where('is_active', true)
            ->where(static function ($query) use ($productId, $optionIds): void {
                $query->where('product_id', $productId)->orWhereIn('option_id', $optionIds);
            })->orderBy('id')->get();

        foreach ($policies->whereNull('product_id') as $policy) {
            $terms[$policy->component_key->value] = $policy->warranty_months;
        }

        foreach ($policies->whereNotNull('product_id') as $policy) {
            $terms[$policy->component_key->value] = $policy->warranty_months;
        }

        ksort($terms);

        return array_map(static fn (string $component, int $months): array => ['component' => $component, 'months' => $months], array_keys($terms), $terms);
    }
}
