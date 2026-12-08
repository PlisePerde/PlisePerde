<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Manual per-currency price exceptions (DBA-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('variant_prices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('variant_id');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('amount_minor');
            $table->unsignedInteger('version')->default(1);
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['variant_id', 'currency_code'], 'uq_variant_prices_variant_currency');
            $table->foreign('variant_id', 'fk_variant_prices_variant')->references('id')->on('product_variants')->cascadeOnDelete();
            $table->foreign('currency_code', 'fk_variant_prices_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_variant_prices_user')->references('id')->on('users')->restrictOnDelete();
        }, [
            'ck_variant_prices_amount' => 'amount_minor >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_prices');
    }
};
