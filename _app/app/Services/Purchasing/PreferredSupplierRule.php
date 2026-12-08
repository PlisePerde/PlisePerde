<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Models\SupplierMaterial;

/**
 * A material has at most one preferred supplier (SAT-05). The rule lives here, not in a database index, because it is partial:
 * when a price row becomes the preferred one, the other suppliers' rows for the same material stop being preferred.
 */
final class PreferredSupplierRule
{
    public function enforce(SupplierMaterial $price): void
    {
        if (! $price->is_preferred) {
            return;
        }

        SupplierMaterial::query()
            ->where('material_id', $price->material_id)
            ->whereKeyNot($price->getKey())
            ->where('is_preferred', true)
            ->update(['is_preferred' => false]);
    }
}
