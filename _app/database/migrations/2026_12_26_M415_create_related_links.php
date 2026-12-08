<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The page-specific internal links (ADR-0789, spec 091): the links an editor chose or the engine suggested per source and language,
 * and the mode of each source (automatic, manual, off) with the fingerprint of what the suggestions were computed from.
 *
 * `source_id` and `target_id` are polymorphic ids named by `*_type` (product, category, page, post): the documented ADR-0090
 * exception, so no foreign key; rows of a deleted source or target are removed by the content observers.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('related_links', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type', 16);
            $table->unsignedBigInteger('source_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('target_type', 16);
            $table->unsignedBigInteger('target_id');
            $table->unsignedTinyInteger('position');
            $table->string('origin', 8);
            $table->unsignedSmallInteger('score')->nullable();
            $table->datetimes();

            $table->unique(['source_type', 'source_id', 'locale', 'target_type', 'target_id'], 'uq_related_links_pair');
            $table->index(['source_type', 'source_id', 'locale', 'position'], 'ix_related_links_source');
            $table->index(['target_type', 'target_id'], 'ix_related_links_target');
            $table->foreign('locale', 'fk_related_links_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
            'ck_related_links_source_type' => "source_type IN ('product','category','page','post')",
            'ck_related_links_target_type' => "target_type IN ('product','category','page','post')",
            'ck_related_links_origin' => "origin IN ('auto','manual')",
            'ck_related_links_position' => 'position BETWEEN 1 AND 3',
        ]);

        CheckedTable::create('related_link_modes', function (Blueprint $table): void {
            $table->id();
            $table->string('source_type', 16);
            $table->unsignedBigInteger('source_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('mode', 8);
            $table->char('content_hash', 40)->nullable();
            $table->dateTime('computed_at')->nullable();
            $table->datetimes();

            $table->unique(['source_type', 'source_id', 'locale'], 'uq_related_link_modes_source');
            $table->foreign('locale', 'fk_related_link_modes_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
            'ck_related_link_modes_source_type' => "source_type IN ('product','category','page','post')",
            'ck_related_link_modes_mode' => "mode IN ('auto','manual','off')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('related_link_modes');
        Schema::dropIfExists('related_links');
    }
};
