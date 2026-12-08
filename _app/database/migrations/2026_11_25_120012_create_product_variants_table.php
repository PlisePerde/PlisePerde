<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stock-price units (catalog.md §3). material_id gets its FK with the materials table (inventory phase). TRY amounts (DBC-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('sku_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('option_signature', 128)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('fabric_option_id')->nullable();
            $table->unsignedBigInteger('material_id')->nullable();
            $table->bigInteger('base_price_minor')->default(0);
            $table->string('status', 32)->default('active');
            $table->integer('sort_order')->default(0);
            $table->string('gtin', 14)->nullable();
            $table->unsignedInteger('package_length_mm')->nullable();
            $table->unsignedInteger('package_width_mm')->nullable();
            $table->unsignedInteger('package_height_mm')->nullable();
            $table->unsignedInteger('weight_g')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('sku_key', 'uq_product_variants_sku_key');
            $table->unique(['product_id', 'option_signature'], 'uq_product_variants_product_signature');
            $table->unique(['product_id', 'id'], 'uq_product_variants_product_id');
            $table->foreign('product_id', 'fk_product_variants_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('fabric_option_id', 'fk_product_variants_fabric_option')->references('id')->on('options')->restrictOnDelete();
        }, [
            'ck_product_variants_base_price' => 'base_price_minor >= 0',
            'ck_product_variants_status' => "status IN ('active', 'archived')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
