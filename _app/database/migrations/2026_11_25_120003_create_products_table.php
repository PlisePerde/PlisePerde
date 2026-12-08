<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Products (docs/04-database/schema/catalog.md SCT-01, SCT-02). default_price_matrix_id gets its FK in a later migration (circular with price_matrices, MIG-04).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('products', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('type', 32);
            $table->string('pricing_strategy', 32);
            $table->boolean('is_fixed_price_exception')->default(false);
            $table->string('status', 32)->default('draft');
            $table->unsignedBigInteger('tax_class_id');
            $table->unsignedInteger('default_width_mm')->nullable();
            $table->unsignedInteger('default_height_mm')->nullable();
            $table->unsignedInteger('min_width_mm')->nullable();
            $table->unsignedInteger('max_width_mm')->nullable();
            $table->unsignedInteger('min_height_mm')->nullable();
            $table->unsignedInteger('max_height_mm')->nullable();
            $table->unsignedInteger('min_billable_area_mm2')->nullable();
            $table->unsignedSmallInteger('tolerance_mm')->nullable();
            $table->boolean('has_stock_tracking')->default(false);
            $table->unsignedSmallInteger('production_lead_days')->nullable();
            $table->unsignedBigInteger('default_price_matrix_id')->nullable();
            $table->unsignedInteger('price_version')->default(1);
            $table->unsignedSmallInteger('package_padding_mm')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_products_public_id');
            $table->index(['type', 'status', 'id'], 'ix_products_type_status');
            $table->index(['status', 'published_at', 'id'], 'ix_products_status_published');
            $table->foreign('tax_class_id', 'fk_products_tax_class')->references('id')->on('tax_classes')->restrictOnDelete();
        }, [
            'ck_products_is_fixed_price_exception' => 'is_fixed_price_exception IN (0, 1)',
            'ck_products_has_stock_tracking' => 'has_stock_tracking IN (0, 1)',
            'ck_products_type' => "type IN ('made_to_measure', 'standard', 'service', 'fabric_sample')",
            'ck_products_pricing_strategy' => "pricing_strategy IN ('area', 'matrix', 'fixed')",
            'ck_products_status' => "status IN ('draft', 'published', 'archived')",
            'ck_products_strategy_type' => "(type IN ('standard', 'service', 'fabric_sample') AND pricing_strategy = 'fixed') OR (type = 'made_to_measure' AND (pricing_strategy IN ('area', 'matrix') OR (pricing_strategy = 'fixed' AND is_fixed_price_exception = 1)))",
            'ck_products_dimensions' => "type <> 'made_to_measure' OR (default_width_mm IS NOT NULL AND default_height_mm IS NOT NULL AND min_width_mm IS NOT NULL AND max_width_mm IS NOT NULL AND min_height_mm IS NOT NULL AND max_height_mm IS NOT NULL AND min_width_mm <= default_width_mm AND default_width_mm <= max_width_mm AND min_height_mm <= default_height_mm AND default_height_mm <= max_height_mm)",
            'ck_products_published_at' => "status <> 'published' OR published_at IS NOT NULL",
            'ck_products_archived_at' => "(status = 'archived') = (archived_at IS NOT NULL)",
            'ck_products_matrix' => "pricing_strategy <> 'matrix' OR status = 'draft' OR default_price_matrix_id IS NOT NULL",
            'ck_products_price_version' => 'price_version >= 1',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
