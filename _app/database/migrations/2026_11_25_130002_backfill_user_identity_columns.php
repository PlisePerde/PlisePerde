<?php

declare(strict_types=1);

use App\Services\Identity\EmailKey;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fills public_id and email_key of users that existed before the identity columns (rows are few; new rows get both on save).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->whereNull('public_id')->orWhereNull('email_key')->get(['id', 'email', 'public_id', 'email_key']) as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'public_id' => $user->public_id ?? Str::upper((string) Str::ulid()),
                'email_key' => $user->email_key ?? EmailKey::of((string) $user->email),
            ]);
        }
    }

    public function down(): never
    {
        throw new LogicException('A data backfill is not reversible (MIG-18).');
    }
};
