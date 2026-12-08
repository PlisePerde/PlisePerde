<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option texts per locale.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('option_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('option_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);
            $table->text('description')->nullable();

            $table->unique(['option_id', 'locale'], 'uq_option_translations_option_locale');
            $table->foreign('option_id', 'fk_option_translations_option')->references('id')->on('options')->cascadeOnDelete();
            $table->foreign('locale', 'fk_option_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('option_translations');
    }
};
