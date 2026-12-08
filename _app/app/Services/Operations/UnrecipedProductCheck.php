<?php

declare(strict_types=1);

namespace App\Services\Operations;

use App\Enums\ProductType;
use App\Enums\PublicationStatus;
use App\Enums\RecipeStatus;
use Illuminate\Support\Facades\DB;

/**
 * Published made-to-measure products with no recipe in force, whether stock tracking is on or off: their orders open production jobs
 * that take nothing from stock and print no cut sizes (B-002).
 */
final readonly class UnrecipedProductCheck
{
    /**
     * @return list<string>
     */
    public function problems(): array
    {
        $bare = DB::table('products as p')->where('p.type', ProductType::MadeToMeasure->value)->where('p.status', PublicationStatus::Published->value)->whereNull('p.archived_at')
            ->whereNotExists(static fn ($recipe) => $recipe->selectRaw('1')->from('bill_of_materials as b')->whereColumn('b.product_id', 'p.id')->where('b.status', RecipeStatus::Active->value))
            ->count();

        return $bare === 0 ? [] : ["Published made-to-measure products without an active recipe: {$bare}. Their production jobs take no material from stock and print no cut sizes."];
    }
}
