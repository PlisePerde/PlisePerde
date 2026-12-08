<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\VariantStatus;
use App\Models\ProductOptionGroup;
use Illuminate\Support\Facades\DB;

/**
 * An option group that a variant stands on (the fabric of a variant, `product_variants.fabric_option_id`) cannot be taken off the
 * product: the variant would keep a signature for a group the product no longer has and could not be priced or sold.
 */
final readonly class OptionGroupUnlinkGuard
{
    /**
     * How many active variants of the product depend (an archived variant is no longer sold) on a value of the linked group.
     */
    public function dependentVariants(ProductOptionGroup $link): int
    {
        return DB::table('product_variants as v')->join('options as o', 'o.id', '=', 'v.fabric_option_id')
            ->where('v.product_id', $link->product_id)->where('v.status', VariantStatus::Active->value)->where('o.option_group_id', $link->option_group_id)->count();
    }
}
