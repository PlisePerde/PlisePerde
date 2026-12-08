<?php

declare(strict_types=1);

namespace App\Services\Regions;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The tax classes that must have a VAT rate wherever the shop sells: the active ones and every class a product still uses,
 * whether or not it was switched off (BLG-03, BLG-20).
 */
final class ProtectedTaxClasses
{
    public function query(): Builder
    {
        return DB::table('tax_classes')->where(static function (Builder $query): void {
            $query->where('tax_classes.is_active', true)->orWhereIn('tax_classes.id', DB::table('products')->select('tax_class_id'));
        });
    }

    public function includes(int $taxClassId): bool
    {
        return $this->query()->where('tax_classes.id', $taxClassId)->exists();
    }

    public function productCount(int $taxClassId): int
    {
        return DB::table('products')->where('tax_class_id', $taxClassId)->count();
    }
}
