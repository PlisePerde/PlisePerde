<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-product VAT override for a zone (catalog.md §4).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_zone_tax_overrides', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('zone_id');
            $table->string('tax_mode', 32);
            $table->unsignedInteger('rate_numerator')->nullable();
            $table->unsignedInteger('rate_denominator')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['product_id', 'zone_id'], 'uq_prod_ztax_product_zone');
            $table->foreign('product_id', 'fk_prod_ztax_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('zone_id', 'fk_prod_ztax_zone')->references('id')->on('zones')->restrictOnDelete();
        }, [
            'ck_prod_ztax_mode' => "tax_mode IN ('domestic', 'exempt', 'custom')",
            'ck_prod_ztax_custom' => "tax_mode <> 'custom' OR (rate_numerator IS NOT NULL AND rate_denominator IS NOT NULL AND rate_denominator > 0)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_zone_tax_overrides');
    }
};
