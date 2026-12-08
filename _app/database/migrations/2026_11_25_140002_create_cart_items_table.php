<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cart lines: one row per distinct configuration (SCO-01); quoted price is for display, checkout recalculates.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('cart_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cart_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id');
            $table->json('configuration');
            $table->unsignedSmallInteger('configuration_version')->default(1);
            $table->char('configuration_hash', 64)->collation('utf8mb4_0900_bin');
            $table->char('parent_line_hash', 64)->collation('utf8mb4_0900_bin')->nullable();
            $table->unsignedInteger('width_mm')->nullable();
            $table->unsignedInteger('height_mm')->nullable();
            $table->unsignedInteger('quantity');
            $table->bigInteger('quoted_unit_price_minor')->nullable();
            $table->unsignedInteger('quoted_price_version')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['cart_id', 'configuration_hash'], 'uq_cart_items_cart_hash');
            $table->foreign('cart_id', 'fk_cart_items_cart')->references('id')->on('carts')->cascadeOnDelete();
            $table->foreign(['product_id', 'variant_id'], 'fk_cart_items_variant')->references(['product_id', 'id'])->on('product_variants')->restrictOnDelete();
        }, [
            'ck_cart_items_quantity' => 'quantity > 0',
            'ck_cart_items_size' => '(width_mm IS NULL) = (height_mm IS NULL)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
