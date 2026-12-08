<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Data\Inventory\MovementSource;
use App\Enums\InventoryMovementReason;
use App\Exceptions\Inventory\InsufficientStockException;
use App\Exceptions\Production\ProductionJobException;
use App\Models\Material;
use App\Services\Inventory\InventoryLedger;
use Illuminate\Support\Facades\DB;

/**
 * Unplanned damage of material (STK-29, URT-21): a `production_waste` movement that always names its production job and a
 * reason, also for the extra material a rework needs. It takes free stock only, never what other orders reserved.
 */
final readonly class ProductionWaste
{
    public function __construct(private InventoryLedger $ledger) {}

    /**
     * @param  string  $requestKey  made when the form opens, so a double submit records the waste once
     *
     * @throws ProductionJobException
     */
    public function record(string $jobPublicId, int $materialId, int $quantity, string $reason, string $requestKey, ?int $lotId = null, ?int $actorId = null): void
    {
        if (trim($reason) === '') {
            throw ProductionJobException::reasonRequired();
        }

        DB::transaction(function () use ($jobPublicId, $materialId, $quantity, $reason, $requestKey, $lotId, $actorId): void {
            $jobId = (int) DB::table('production_jobs')->where('public_id', $jobPublicId)->lockForUpdate()->firstOrFail()->id;
            $material = Material::query()->findOrFail($materialId);
            $key = 'waste:job:'.$jobId.':'.$requestKey;

            try {
                $this->ledger->withdraw($material, $quantity, InventoryMovementReason::ProductionWaste, $key, $lotId, $actorId, mb_substr($reason, 0, 500), source: MovementSource::productionJob($jobId));
            } catch (InsufficientStockException) {
                throw ProductionJobException::wasteExceedsStock($material->code_key);
            }
        });
    }
}
