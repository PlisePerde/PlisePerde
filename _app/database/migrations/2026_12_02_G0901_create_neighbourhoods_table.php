<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Official neighbourhoods of a district (docs/04-database/schema/core.md, ADR-0390). Reference data: a removed neighbourhood is
 * deactivated, never deleted, so old addresses stay linked. The address form keeps free text; this table feeds autocomplete once loaded.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('neighbourhoods', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('district_id');
            $table->string('official_code', 16);
            $table->string('name', 150);
            $table->string('name_folded', 150);
            $table->string('postal_code', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->unique(['district_id', 'official_code'], 'uq_nbh_district_code');
            $table->index(['district_id', 'name_folded'], 'ix_nbh_district_folded');
            $table->foreign('district_id', 'fk_nbh_district')->references('id')->on('districts')->restrictOnDelete();
        }, [
            'ck_nbh_active' => 'is_active IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('neighbourhoods');
    }
};
