<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data step of the campaign scope migration, kept apart from the schema change (MIG-03).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Offer promotions already reached their one offered product, services included (KMP-43); they keep doing so.
        DB::table('promotions')->whereNotNull('offer_id')->update(['includes_services' => true]);

        $default = DB::table('locales')->where('is_default', true)->value('code');

        if (is_string($default)) {
            DB::table('promotion_translations')->insertUsing(
                ['promotion_id', 'locale', 'title', 'created_at', 'updated_at'],
                DB::table('promotions')->whereNotNull('title')->where('title', '<>', '')->selectRaw('id, ?, title, created_at, updated_at', [$default]),
            );
        }
    }

    public function down(): void
    {
        // The rows go with the schema of the previous migration.
    }
};
