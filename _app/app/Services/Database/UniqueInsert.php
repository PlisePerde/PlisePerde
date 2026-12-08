<?php

declare(strict_types=1);

namespace App\Services\Database;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * The insert of an idempotency path (database contract, "upsert, insertOrIgnore"): only the expected "this key exists
 * already" is swallowed. Every other database error, which `insertOrIgnore` would hide, reaches the caller.
 */
final class UniqueInsert
{
    /**
     * @param  array<string, mixed>  $values
     * @return bool false when a row with the same unique key is there already
     */
    public static function attempt(string $table, array $values): bool
    {
        try {
            // Its own savepoint, so a refused row does not spoil a surrounding transaction.
            return DB::transaction(static fn (): bool => DB::table($table)->insert($values));
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
