<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The typed spelling of a search, in lower case, so the popular list shows words as visitors write them (ARA-62, ADR-0752).
 * Older rows stay empty and fall back to the folded form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_queries', function (Blueprint $table): void {
            $table->string('query_text', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('search_queries', function (Blueprint $table): void {
            $table->dropColumn('query_text');
        });
    }
};
