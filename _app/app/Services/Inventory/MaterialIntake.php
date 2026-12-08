<?php

declare(strict_types=1);

namespace App\Services\Inventory;

use App\Models\Material;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Every material gets its single stock row in the same transaction, empty until a movement fills it (SIP-01).
 */
final readonly class MaterialIntake
{
    public function __construct(private InventoryLedger $ledger) {}

    /**
     * @param  Closure(): Material  $create  writes the material itself
     */
    public function create(Closure $create): Material
    {
        return DB::transaction(function () use ($create): Material {
            $material = $create();
            $this->ledger->ensureLevel($material);

            return $material;
        });
    }
}
