<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Group price list (docs/03-domain/b2b.md B2B-06…09, ADR-0082): the base price of a product or one variant for one customer
 * group. One row holds either the strategy price (fixed price or price per square metre, kuruş) or the matrix the group
 * uses; products without a row keep the retail price (B2B-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('customer_group_prices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_group_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('product_variant_id')->nullable();
            $table->bigInteger('price_minor')->nullable();
            $table->unsignedBigInteger('price_matrix_id')->nullable();
            $table->string('scope_key', 64);
            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->datetimes();

            $table->unique(['customer_group_id', 'scope_key'], 'uq_group_prices_scope');
            $table->index(['customer_group_id', 'product_id'], 'ix_group_prices_product');
            $table->foreign('customer_group_id', 'fk_group_prices_group')->references('id')->on('customer_groups')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_group_prices_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('product_variant_id', 'fk_group_prices_variant')->references('id')->on('product_variants')->cascadeOnDelete();
            $table->foreign('price_matrix_id', 'fk_group_prices_matrix')->references('id')->on('price_matrices')->restrictOnDelete();
        }, [
            'ck_group_prices_one_price' => '(price_minor IS NOT NULL AND price_matrix_id IS NULL) OR (price_minor IS NULL AND price_matrix_id IS NOT NULL)',
            'ck_group_prices_amount' => 'price_minor IS NULL OR price_minor >= 0',
            'ck_group_prices_window' => 'valid_until IS NULL OR valid_from IS NULL OR valid_until > valid_from',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_group_prices');
    }
};
