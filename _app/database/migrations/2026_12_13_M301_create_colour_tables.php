<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The colour dictionary of the shop, the colours of products and fabric values, and the colour series that makes several
 * product pages one family (ADR-0753). docs/04-database/schema/catalog.md. Additive.
 */
return new class extends Migration
{
    private const string FAMILIES = "'white', 'cream', 'beige', 'brown', 'grey', 'black', 'blue', 'green', 'yellow', 'orange', 'red', 'pink', 'purple', 'patterned'";

    public function up(): void
    {
        CheckedTable::create('colours', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('code_key', 40)->collation('utf8mb4_0900_bin');
            $table->char('colour_hex', 7)->collation('utf8mb4_0900_bin');
            $table->string('family_key', 32)->collation('utf8mb4_0900_bin');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_colours_public_id');
            $table->unique('code_key', 'uq_colours_code');
            $table->index(['is_active', 'sort_order'], 'ix_colours_active_sort');
        }, [
            'ck_colours_hex' => "length(colour_hex) = 7 AND substr(colour_hex, 1, 1) = '#'",
            'ck_colours_family' => 'family_key IN ('.self::FAMILIES.')',
            'ck_colours_sort_order' => 'sort_order >= 0',
            'ck_colours_is_active' => 'is_active IN (0, 1)',
        ]);

        CheckedTable::create('colour_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('colour_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 60);

            $table->unique(['colour_id', 'locale'], 'uq_colour_translations_colour_locale');
            $table->foreign('colour_id', 'fk_colour_translations_colour')->references('id')->on('colours')->cascadeOnDelete();
            $table->foreign('locale', 'fk_colour_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        CheckedTable::create('product_colours', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('colour_id');
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->unique(['product_id', 'colour_id'], 'uq_product_colours_pair');
            $table->index('colour_id', 'ix_product_colours_colour');
            $table->foreign('product_id', 'fk_product_colours_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('colour_id', 'fk_product_colours_colour')->references('id')->on('colours')->restrictOnDelete();
        }, ['ck_product_colours_sort_order' => 'sort_order >= 0']);

        CheckedTable::create('option_colours', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('option_id');
            $table->unsignedBigInteger('colour_id');
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->unique(['option_id', 'colour_id'], 'uq_option_colours_pair');
            $table->index('colour_id', 'ix_option_colours_colour');
            $table->foreign('option_id', 'fk_option_colours_option')->references('id')->on('options')->cascadeOnDelete();
            $table->foreign('colour_id', 'fk_option_colours_colour')->references('id')->on('colours')->restrictOnDelete();
        }, ['ck_option_colours_sort_order' => 'sort_order >= 0']);

        CheckedTable::create('colour_series', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('code_key', 40)->collation('utf8mb4_0900_bin');
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_colour_series_public_id');
            $table->unique('code_key', 'uq_colour_series_code');
        }, ['ck_colour_series_is_active' => 'is_active IN (0, 1)']);

        CheckedTable::create('colour_series_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('colour_series_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 150);
            $table->text('description')->nullable();

            $table->unique(['colour_series_id', 'locale'], 'uq_colour_series_translations_series_locale');
            $table->foreign('colour_series_id', 'fk_colour_series_translations_series')->references('id')->on('colour_series')->cascadeOnDelete();
            $table->foreign('locale', 'fk_colour_series_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        CheckedTable::create('colour_series_products', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('colour_series_id');
            $table->unsignedBigInteger('product_id');

            // A product page belongs to at most one family.
            $table->unique('product_id', 'uq_colour_series_products_product');
            $table->index('colour_series_id', 'ix_colour_series_products_series');
            $table->foreign('colour_series_id', 'fk_colour_series_products_series')->references('id')->on('colour_series')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_colour_series_products_product')->references('id')->on('products')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['colour_series_products', 'colour_series_translations', 'colour_series', 'option_colours', 'product_colours', 'colour_translations', 'colours'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
