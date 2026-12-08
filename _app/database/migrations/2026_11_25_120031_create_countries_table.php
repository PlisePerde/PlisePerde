<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Countries (docs/04-database/schema/core.md); names live in country_translations.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('countries', function (Blueprint $table): void {
            $table->id();
            $table->char('code', 2)->collation('utf8mb4_0900_bin');
            $table->char('iso3', 3)->collation('utf8mb4_0900_bin');
            $table->string('phone_country_code', 4);
            $table->boolean('is_active')->default(true);
            $table->string('address_format_key', 32)->default('generic');
            $table->smallInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code', 'uq_countries_code');
            $table->unique('iso3', 'uq_countries_iso3');
        }, [
            'ck_countries_is_active' => 'is_active IN (0, 1)',
            'ck_countries_code' => 'code = upper(code)',
            'ck_countries_iso3' => 'iso3 = upper(iso3)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
