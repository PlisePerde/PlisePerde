<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Selling zones: currency and VAT mode. A zone without a decided VAT mode cannot be active (Q-15).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('zones', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->string('tax_mode', 32)->nullable();
            $table->boolean('prices_include_tax')->default(true);
            $table->boolean('is_active')->default(false);
            $table->integer('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code_key', 'uq_zones_code_key');
            $table->foreign('currency_code', 'fk_zones_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_zones_prices_include_tax' => 'prices_include_tax IN (0, 1)',
            'ck_zones_is_active' => 'is_active IN (0, 1)',
            'ck_zones_tax_mode' => "tax_mode IS NULL OR tax_mode IN ('domestic', 'exempt', 'custom')",
            'ck_zones_active_needs_mode' => 'is_active = 0 OR tax_mode IS NOT NULL',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
