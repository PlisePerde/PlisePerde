<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Models\SupplierMaterial;
use Illuminate\Support\Facades\DB;

/**
 * Saves a supplier price together with the "one preferred supplier per material" rule, in one transaction.
 */
final readonly class SupplierPriceWriter
{
    public function __construct(private PreferredSupplierRule $preferred) {}

    public function create(SupplierMaterial $price): void
    {
        DB::transaction(function () use ($price): void {
            $price->save();
            $this->preferred->enforce($price);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SupplierMaterial $price, array $data): void
    {
        DB::transaction(function () use ($price, $data): void {
            $price->update($data);
            $this->preferred->enforce($price);
        });
    }
}
