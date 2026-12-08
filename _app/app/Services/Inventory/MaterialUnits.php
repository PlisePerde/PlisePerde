<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Enums\MaterialUnit;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Facades\DB;

/**
 * The stock unit of a material, read once per request however many rows and fields ask for it.
 */
#[Scoped]
final class MaterialUnits
{
    /** @var array<int, MaterialUnit|null> */
    private array $units = [];

    public function of(?int $materialId): ?MaterialUnit
    {
        if ($materialId === null) {
            return null;
        }

        if (! array_key_exists($materialId, $this->units)) {
            $unit = DB::table('materials')->where('id', $materialId)->value('unit');
            $this->units[$materialId] = is_string($unit) ? MaterialUnit::tryFrom($unit) : null;
        }

        return $this->units[$materialId];
    }
}
