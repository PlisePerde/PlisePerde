<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Zone names per locale.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('zone_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('zone_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);

            $table->unique(['zone_id', 'locale'], 'uq_zone_translations_zone_locale');
            $table->foreign('zone_id', 'fk_zone_translations_zone')->references('id')->on('zones')->cascadeOnDelete();
            $table->foreign('locale', 'fk_zone_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_translations');
    }
};
