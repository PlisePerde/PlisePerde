<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\ProductType;
use App\Enums\RecipeStatus;
use Illuminate\Support\Facades\DB;

/**
 * Made-to-measure products with stock tracking and no recipe in force (AV-04).
 */
final class RecipeGaps
{
    public function count(): int
    {
        return DB::table('products as p')->where('p.type', ProductType::MadeToMeasure->value)->whereIn('p.has_stock_tracking', [true])->whereNull('p.archived_at')
            ->whereNotExists(static fn ($recipe) => $recipe->selectRaw('1')->from('bill_of_materials as b')->whereColumn('b.product_id', 'p.id')->where('b.status', RecipeStatus::Active->value))
            ->count();
    }
}
