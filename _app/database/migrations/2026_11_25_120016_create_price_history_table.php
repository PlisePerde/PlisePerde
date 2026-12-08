<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only price history for the 30-day lowest price rule (SCT-11). promotion_id gets its FK with the marketing tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('price_history', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('amount_minor');
            $table->string('source', 32);
            $table->unsignedBigInteger('promotion_id')->nullable();
            $table->dateTime('effective_from');
            $table->dateTime('effective_until')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['product_id', 'currency_code', 'effective_from'], 'ix_price_history_lookup');
            $table->foreign('product_id', 'fk_price_history_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('variant_id', 'fk_price_history_variant')->references('id')->on('product_variants')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_price_history_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_price_history_source' => "source IN ('base_change', 'promotion_start', 'promotion_end', 'fx_change')",
            'ck_price_history_amount' => 'amount_minor >= 0',
            'ck_price_history_range' => 'effective_until IS NULL OR effective_until > effective_from',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('price_history');
    }
};
