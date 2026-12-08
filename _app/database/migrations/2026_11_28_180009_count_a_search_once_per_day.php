<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A session counts the same search once a day, enforced by the database. The migration removes no row: it stops and names the
 * cleanup command when duplicates exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        $groups = DB::table('search_queries')->select('session_key_hash')->groupBy('session_key_hash', 'locale', 'query_folded', 'searched_on')->havingRaw('count(*) > 1')->getCountForPagination();

        if ($groups > 0) {
            throw new RuntimeException("{$groups} searches are stored twice for one session and day. Run `php artisan search:prune-queries --duplicates`, then migrate again.");
        }

        Schema::table('search_queries', static function (Blueprint $table): void {
            $table->unique(['session_key_hash', 'locale', 'query_folded', 'searched_on'], 'uq_search_queries_session');
            $table->dropIndex('ix_search_queries_session');
        });
    }

    public function down(): void
    {
        Schema::table('search_queries', static function (Blueprint $table): void {
            $table->index(['session_key_hash', 'locale', 'query_folded'], 'ix_search_queries_session');
            $table->dropUnique('uq_search_queries_session');
        });
    }
};
