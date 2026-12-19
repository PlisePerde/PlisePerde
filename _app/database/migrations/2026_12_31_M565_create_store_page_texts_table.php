<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The guide below the tool of a fixed storefront page (spec 101, ADR-0838, user decision 18.12.2026): its heading and rich text per
 * language, edited on the page's SEO screen. The page keys are `StorePageTexts::PAGES` (favourites, comparison today).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('store_page_texts', function (Blueprint $table): void {
            $table->id();
            $table->string('page_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('title', 160)->nullable();
            $table->text('body')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['page_key', 'locale'], 'uq_store_page_texts_page_locale');
            $table->foreign('locale', 'fk_store_page_texts_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_page_texts');
    }
};
