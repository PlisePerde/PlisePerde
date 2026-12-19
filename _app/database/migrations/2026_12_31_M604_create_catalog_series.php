<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Database\Seeders\Reference\CatalogSeriesSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A catalogue page shows one or more fabric series (spec 112, ADR-0856): the product category, the cross-section its leaves are cut to
 * and one sentence in every language. The single `catalog_pages.category_id` of spec 085 is no longer read or written; the column is
 * dropped by a later release (expand, then contract).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('catalog_series', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('catalog_page_id')->constrained('catalog_pages', 'id', 'fk_catalog_series_page')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories', 'id', 'fk_catalog_series_category')->restrictOnDelete();
            $table->string('edge_key', 16);
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['catalog_page_id', 'category_id'], 'uq_catalog_series_category');
            $table->index('category_id', 'ix_catalog_series_category');
        }, [
            'ck_catalog_series_edge' => "edge_key IN ('pleat', 'cell')",
            'ck_catalog_series_sort_order' => 'sort_order >= 0',
        ]);

        CheckedTable::create('catalog_series_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('catalog_series_id')->constrained('catalog_series', 'id', 'fk_catalog_series_texts_series')->cascadeOnDelete();
            $table->string('locale', 10);
            $table->string('line', 160);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['catalog_series_id', 'locale'], 'uq_catalog_series_texts_locale');
            $table->index('locale', 'ix_catalog_series_texts_locale');
            $table->foreign('locale', 'fk_catalog_series_texts_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        // A fresh install has no catalogue page yet; ReferenceDataSeeder adds the series after the pages.
        if (DB::table('catalog_pages')->exists()) {
            app(CatalogSeriesSeeder::class)->run();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_series_translations');
        Schema::dropIfExists('catalog_series');
    }
};
