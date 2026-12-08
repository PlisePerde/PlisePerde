<?php

declare(strict_types=1);

namespace App\Services\Warranty;

use App\Enums\WarrantyComponent;
use App\Models\User;
use App\Models\WarrantyPolicy;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * One term for many products at once. A product that already has a term for the component keeps one row: its months are
 * updated and it is switched on, because a product and component have a single term.
 */
final readonly class WarrantyBulkDefine
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  list<int>  $productIds
     * @return int products that now carry the term
     */
    public function define(array $productIds, WarrantyComponent $component, int $months, User $actor): int
    {
        return DB::transaction(function () use ($productIds, $component, $months, $actor): int {
            foreach ($productIds as $productId) {
                $policy = WarrantyPolicy::query()->where('product_id', $productId)->where('component_key', $component->value)->first() ?? new WarrantyPolicy;
                $policy->fill(['product_id' => $productId, 'option_id' => null, 'component_key' => $component, 'warranty_months' => $months, 'is_active' => true]);
                $policy->save();
            }

            $this->audit->record('catalog', 'warranty_defined_in_bulk', 'Warranty term defined for several products', ['component' => $component->value, 'months' => $months, 'products' => $productIds], null, $actor);

            return count($productIds);
        });
    }
}
