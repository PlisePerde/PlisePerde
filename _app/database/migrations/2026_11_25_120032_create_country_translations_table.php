<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Country names per locale.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('country_translations', function (Blueprint $table): void {
            $table->id();
            $table->char('country_code', 2)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);

            $table->unique(['country_code', 'locale'], 'uq_country_translations_country_locale');
            $table->foreign('country_code', 'fk_country_translations_country')->references('code')->on('countries')->cascadeOnDelete();
            $table->foreign('locale', 'fk_country_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('country_translations');
    }
};
