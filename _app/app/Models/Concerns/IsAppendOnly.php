<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Ledger rows are written once and never changed or removed; a correction is a new reversing row (SIP-04, T-2.8.05).
 * This refuses an Eloquent update or delete before it reaches the database.
 */
trait IsAppendOnly
{
    protected static function bootIsAppendOnly(): void
    {
        $refuse = static function (Model $model): never {
            throw new LogicException($model::class.' rows are append-only; write a reversing row instead.');
        };

        static::updating($refuse);
        static::deleting($refuse);
    }
}
