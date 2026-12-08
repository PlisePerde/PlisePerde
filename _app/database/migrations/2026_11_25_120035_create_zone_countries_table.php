<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A country belongs to exactly one zone (SCR-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('zone_countries', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('zone_id');
            $table->char('country_code', 2)->collation('utf8mb4_0900_bin');

            $table->unique('country_code', 'uq_zone_countries_country');
            $table->index('zone_id', 'ix_zone_countries_zone');
            $table->foreign('zone_id', 'fk_zone_countries_zone')->references('id')->on('zones')->restrictOnDelete();
            $table->foreign('country_code', 'fk_zone_countries_country')->references('code')->on('countries')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_countries');
    }
};
