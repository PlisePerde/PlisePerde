<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rollback data step of the review moderation columns (MIG-03): an empty text replaces NULL before the column is required again.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nothing to do: this step only undoes data on rollback.
    }

    public function down(): void
    {
        DB::table('reviews')->whereNull('body')->update(['body' => '']);
    }
};
