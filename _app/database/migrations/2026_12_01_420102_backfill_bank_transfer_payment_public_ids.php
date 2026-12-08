<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data step: every bank transfer written before `public_id` existed receives its ULID (MIG-03, MIG-14).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('bank_transfer_payments')->whereNull('public_id')->orderBy('id')->each(static function (object $row): void {
            DB::table('bank_transfer_payments')->where('id', $row->id)->update(['public_id' => Str::upper((string) Str::ulid())]);
        });
    }

    public function down(): void
    {
        // The identifiers stay: the previous step only allowed empty values, it did not require them.
    }
};
