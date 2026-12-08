<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data step before `public_id` becomes required (MIG-03, MIG-14): a row written without one receives a ULID. The first migrations
 * back-filled the rows of their day but left the columns nullable.
 */
return new class extends Migration
{
    private const array TABLES = ['users', 'activity_log', 'bill_of_materials', 'warranty_policies', 'redirects'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            DB::table($table)->whereNull('public_id')->orderBy('id')->chunkById(500, static function ($rows) use ($table): void {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->id)->whereNull('public_id')->update(['public_id' => Str::upper((string) Str::ulid())]);
                }
            });
        }
    }

    public function down(): void
    {
        // The identifiers stay: the previous step only allowed empty values, it did not require them.
    }
};
