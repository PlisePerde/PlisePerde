<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Search log for the analytics report (docs/04-database/schema/content.md `search_queries`, SCN-07): the folded query, how many
 * products it found and a one-way hash of the session, so one visitor counts once per query. The raw text may hold personal
 * data, so only the folded form is kept and old rows are purged by the retention job.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('search_queries', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('query_folded', 200)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('result_count');
            $table->char('session_key_hash', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('searched_at');

            $table->index(['locale', 'searched_at'], 'ix_search_queries_report');
            $table->index(['session_key_hash', 'locale', 'query_folded'], 'ix_search_queries_session');
            $table->foreign('locale', 'fk_search_queries_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('user_id', 'fk_search_queries_user')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_queries');
    }
};
