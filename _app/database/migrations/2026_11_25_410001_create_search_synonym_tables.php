<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Search synonyms (docs/04-database/schema/content.md): a group ties terms that mean the same, for one language or for all.
 * Terms are stored folded (lower case, no accents) the same way the product names are, so they meet in the search.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('search_synonym_groups', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_search_synonym_groups_public_id');
            $table->foreign('locale', 'fk_search_synonym_groups_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        CheckedTable::create('search_synonym_terms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('search_synonym_group_id');
            $table->string('term_folded', 100)->collation('utf8mb4_0900_bin');

            $table->unique(['search_synonym_group_id', 'term_folded'], 'uq_search_synonym_terms_group_term');
            $table->index('term_folded', 'ix_search_synonym_terms_term');
            $table->foreign('search_synonym_group_id', 'fk_search_synonym_terms_group')->references('id')->on('search_synonym_groups')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_synonym_terms');
        Schema::dropIfExists('search_synonym_groups');
    }
};
