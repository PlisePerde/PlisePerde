<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Category texts per locale (ADR-0008).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('category_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 255);
            $table->mediumText('description')->nullable();

            $table->unique(['category_id', 'locale'], 'uq_category_translations_category_locale');
            $table->foreign('category_id', 'fk_category_translations_category')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('locale', 'fk_category_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('category_translations');
    }
};
