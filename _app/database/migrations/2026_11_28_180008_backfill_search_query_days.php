<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rows written before `searched_on` take their UTC day.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('search_queries')->update(['searched_on' => DB::raw('date(searched_at)')]);
    }

    public function down(): void
    {
        // The rows go with the schema of the previous migration.
    }
};
