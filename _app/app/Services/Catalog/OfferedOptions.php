<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Option;
use App\Models\ProductOption;
use App\Services\Cache\RequestMemo;
use Illuminate\Database\Eloquent\Collection;

/**
 * The active values a product offers, with their texts, groups and pictures, in group and value order. The wizard, the
 * specification table, the fabric comparison and the certificates of one product page read them once (AC-PERF-05).
 */
final readonly class OfferedOptions
{
    public function __construct(private RequestMemo $memo) {}

    /**
     * @return Collection<int, Option>
     */
    public function of(int $productId): Collection
    {
        return $this->memo->remember('offered-options:'.$productId, static fn (): Collection => Option::query()
            ->with(['translations', 'group.translations', 'media'])
            ->whereIn('id', ProductOption::query()->select('option_id')->where('product_id', $productId)->where('is_active', true))
            ->where('is_active', true)->orderBy('option_group_id')->orderBy('sort_order')->orderBy('id')->get());
    }
}
