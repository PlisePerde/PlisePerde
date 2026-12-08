<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Category membership with one primary category per product (SCT-12, KAT-10).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('category_product', function (Blueprint $table): void {
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->string('primary_key', 40)->collation('utf8mb4_0900_bin')->nullable();

            $table->primary(['category_id', 'product_id'], 'pk_category_product');
            $table->unique('primary_key', 'uq_category_product_primary');
            $table->index(['product_id', 'category_id'], 'ix_category_product_product');
            $table->foreign('category_id', 'fk_category_product_category')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_category_product_product')->references('id')->on('products')->cascadeOnDelete();
        }, [
            'ck_category_product_is_primary' => 'is_primary IN (0, 1)',
            'ck_category_product_primary_key' => '(is_primary = 1 AND primary_key IS NOT NULL) OR (is_primary = 0 AND primary_key IS NULL)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('category_product');
    }
};
