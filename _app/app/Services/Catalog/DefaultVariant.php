<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\VariantStatus;
use App\Models\ProductVariant;
use App\Services\Cache\RequestMemo;

/**
 * The variant a product page describes while the visitor has chosen none: the first active one. The structured data, the
 * colour, the material and the shipping fee ask for it in the same request, so it is read once.
 */
final readonly class DefaultVariant
{
    public function __construct(private RequestMemo $memo) {}

    public function of(int $productId): ?ProductVariant
    {
        return $this->memo->remember('default-variant:'.$productId, static fn (): ?ProductVariant => ProductVariant::query()
            ->where('product_id', $productId)->where('status', VariantStatus::Active->value)->orderBy('sort_order')->orderBy('id')->first());
    }
}
