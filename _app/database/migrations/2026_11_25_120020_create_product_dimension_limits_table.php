<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option-specific narrowing of the product size limits; the effective limit is the intersection.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_dimension_limits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('option_id');
            $table->unsignedInteger('min_width_mm')->nullable();
            $table->unsignedInteger('max_width_mm')->nullable();
            $table->unsignedInteger('min_height_mm')->nullable();
            $table->unsignedInteger('max_height_mm')->nullable();
            $table->unsignedBigInteger('max_area_mm2')->nullable();

            $table->unique(['product_id', 'option_id'], 'uq_prod_dim_product_option');
            $table->foreign('product_id', 'fk_prod_dim_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('option_id', 'fk_prod_dim_option')->references('id')->on('options')->restrictOnDelete();
        }, [
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_dimension_limits');
    }
};
