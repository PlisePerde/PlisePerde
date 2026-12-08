<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Provinces and districts for address selection (docs/04-database/schema/core.md). Reference data: rows are deactivated, never deleted.
 * Neighbourhoods are typed as free text (Q-65 decision), so no neighbourhood table exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('provinces', function (Blueprint $table): void {
            $table->id();
            $table->char('country_code', 2)->collation('utf8mb4_0900_bin');
            $table->string('official_code', 8);
            $table->string('name', 100);
            $table->string('name_folded', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->unique(['country_code', 'official_code'], 'uq_provinces_country_code');
            $table->index(['country_code', 'is_active', 'name_folded'], 'ix_provinces_country_active_name');
            $table->foreign('country_code', 'fk_provinces_country')->references('code')->on('countries')->restrictOnDelete();
        });

        CheckedTable::create('districts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('province_id');
            $table->string('official_code', 16);
            $table->string('name', 100);
            $table->string('name_folded', 100);
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->unique(['province_id', 'official_code'], 'uq_districts_province_code');
            $table->unique(['province_id', 'name_folded'], 'uq_districts_province_name');
            $table->unique(['province_id', 'id'], 'uq_districts_province_id');
            $table->foreign('province_id', 'fk_districts_province')->references('id')->on('provinces')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
        Schema::dropIfExists('provinces');
    }
};
