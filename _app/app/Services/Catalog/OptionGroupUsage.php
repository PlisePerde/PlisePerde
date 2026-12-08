<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\PublicationStatus;
use Illuminate\Support\Facades\DB;

/**
 * Whether live products still ask their customer to choose from an option group.
 */
final class OptionGroupUsage
{
    public function publishedProductsRequiring(int $optionGroupId): int
    {
        return DB::table('product_option_groups as g')->join('products as p', 'p.id', '=', 'g.product_id')
            ->where('g.option_group_id', $optionGroupId)->where('g.is_required', true)
            ->where('p.status', PublicationStatus::Published->value)->whereNull('p.deleted_at')->count();
    }
}
