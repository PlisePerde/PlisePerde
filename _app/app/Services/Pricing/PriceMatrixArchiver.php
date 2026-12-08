<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceMatrixStatus;
use App\Exceptions\Pricing\PriceMatrixImportException;
use App\Models\PriceMatrix;
use Illuminate\Support\Facades\DB;

/**
 * Retires a price table that never came into force: only a draft may be archived by hand. The table in force is replaced by
 * activating another one (PriceMatrixActivator), never by archiving it.
 */
final class PriceMatrixArchiver
{
    /**
     * @throws PriceMatrixImportException
     */
    public function archive(PriceMatrix $matrix): PriceMatrix
    {
        return DB::transaction(function () use ($matrix): PriceMatrix {
            // Judged again under the same product lock the activator takes, so an activation running beside this one wins cleanly.
            DB::table('products')->where('id', $matrix->product_id)->lockForUpdate()->first();
            $current = PriceMatrix::query()->findOrFail($matrix->id);

            if (! $this->mayArchive($current)) {
                throw new PriceMatrixImportException([['line' => null, 'code' => 'not_a_usable_draft']]);
            }

            DB::table('price_matrices')->where('id', $current->id)->update(['activate_at' => null, 'activation_scheduled_by_user_id' => null]);
            $current->update(['status' => PriceMatrixStatus::Archived]);
            $matrix->setRawAttributes($current->getAttributes(), true);

            return $current;
        });
    }

    public function mayArchive(PriceMatrix $matrix): bool
    {
        return $matrix->status === PriceMatrixStatus::Draft;
    }
}
