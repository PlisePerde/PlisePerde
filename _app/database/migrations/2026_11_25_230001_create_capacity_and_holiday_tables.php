<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Weekly production capacity templates and holidays (docs/04-database/schema/inventory-production.md §4, URT-22, URT-23).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('production_capacities', function (Blueprint $table): void {
            $table->id();
            $table->string('capacity_key', 64);
            $table->unsignedTinyInteger('weekday');
            $table->unsignedInteger('max_units');
            $table->unsignedBigInteger('max_area_mm2')->default(0);
            $table->date('valid_from');
            $table->date('valid_until')->nullable();

            $table->unique(['capacity_key', 'weekday', 'valid_from'], 'uq_prod_cap_key_day_from');
        }, [
            'ck_prod_cap_values' => 'weekday BETWEEN 1 AND 7 AND max_units >= 0 AND max_area_mm2 >= 0',
        ]);

        CheckedTable::create('holidays', function (Blueprint $table): void {
            $table->id();
            $table->date('holiday_date');
            $table->string('name', 150);
            $table->string('kind', 32);
            $table->boolean('is_half_day')->default(false);
            $table->boolean('affects_production')->default(true);
            $table->boolean('affects_shipping')->default(true);
            $table->boolean('affects_installation')->default(true);

            $table->unique(['holiday_date', 'kind'], 'uq_holidays_date_kind');
        }, [
            'ck_holidays_kind' => "kind IN ('public','religious','company')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('production_capacities');
    }
};
