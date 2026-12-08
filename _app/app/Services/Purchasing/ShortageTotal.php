<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Enums\MaterialUnit;
use App\Services\Inventory\MaterialQuantity;
use App\Services\Inventory\MaterialUnits;
use Illuminate\Database\Query\Builder;

/**
 * The sum of the listed shortages with its unit. Quantities of different materials are never added up: the total of a set
 * that holds more than one material is a dash.
 */
final readonly class ShortageTotal
{
    public function __construct(private MaterialUnits $units) {}

    public function of(Builder $query): string
    {
        $totals = $query->clone()->selectRaw('material_id, sum(quantity) as total')->groupBy('material_id')->limit(2)->get();
        $row = $totals->first();
        $unit = $row === null ? null : $this->units->of((int) $row->material_id);

        return $totals->count() !== 1 || $row === null || ! $unit instanceof MaterialUnit ? '—' : MaterialQuantity::format((int) $row->total, $unit);
    }
}
