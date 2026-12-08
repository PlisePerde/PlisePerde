<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product texts per locale (ADR-0008); slug lives in slugs, SEO in seo_metadata.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 255);
            $table->text('short_description')->nullable();
            $table->mediumText('description')->nullable();
            $table->string('name_folded', 255);

            $table->unique(['product_id', 'locale'], 'uq_product_translations_product_locale');
            $table->foreign('product_id', 'fk_product_translations_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('locale', 'fk_product_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_translations');
    }
};
