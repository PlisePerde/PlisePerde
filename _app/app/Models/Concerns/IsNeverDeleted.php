<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Catalog rows are archived, never deleted (SCT-10). The foreign keys already refuse a referenced row; this refuses the delete
 * before it reaches the database, so no screen, job or console command can remove a product, variant, option or category by mistake.
 */
trait IsNeverDeleted
{
    protected static function bootIsNeverDeleted(): void
    {
        static::deleting(static function (Model $model): void {
            throw new LogicException($model::class.' rows are archived, never deleted (SCT-10).');
        });
    }
}
