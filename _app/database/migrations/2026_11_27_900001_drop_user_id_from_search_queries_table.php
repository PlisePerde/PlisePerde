<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ARA-52 forbids writing a user id, address or e-mail into the search log. The column was never written by the application
 * (SearchLog keeps only the keyed session hash), so every existing value is NULL and nothing is lost by removing it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('search_queries', 'user_id')) {
            return;
        }

        Schema::table('search_queries', function (Blueprint $table): void {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['user_id'] : 'fk_search_queries_user');
            $table->dropColumn('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('search_queries', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->after('session_key_hash');
        });
    }
};
