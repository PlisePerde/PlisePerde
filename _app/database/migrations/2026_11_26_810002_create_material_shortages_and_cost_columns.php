<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backorder shortages (Q-60) and weighted average material cost with the exchange rate copied onto the receipt (Q-51, Q-52,
 * docs/03-domain/purchasing.md SAT-26…SAT-29). Costs are TRY minor units per base unit, scaled by `cost_denominator`.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('material_shortages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('material_id');
            $table->bigInteger('quantity');
            $table->unsignedSmallInteger('lead_days');
            $table->date('expected_date');
            $table->string('status', 32)->default('open');
            $table->dateTime('covered_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['order_item_id', 'material_id'], 'uq_material_shortages_item_material');
            $table->index(['material_id', 'status', 'id'], 'ix_material_shortages_queue');
            $table->foreign('order_id', 'fk_material_shortages_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('material_id', 'fk_material_shortages_material')->references('id')->on('materials')->restrictOnDelete();
        }, [
            'ck_material_shortages_quantity' => 'quantity > 0',
            'ck_material_shortages_status' => "status IN ('open','covered','cancelled')",
        ]);

        Schema::table('materials', function (Blueprint $table): void {
            $table->bigInteger('cost_numerator_minor')->nullable();
            $table->unsignedInteger('cost_denominator')->default(1_000_000);
        });

        Schema::table('goods_receipt_items', function (Blueprint $table): void {
            $table->bigInteger('unit_price_minor')->nullable();
            $table->bigInteger('price_unit_qty')->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->unsignedBigInteger('fx_rate_numerator')->nullable();
            $table->unsignedBigInteger('fx_rate_denominator')->nullable();
            $table->string('fx_rate_kind', 32)->nullable();
            $table->char('fx_pivot_currency', 3)->nullable();
            $table->bigInteger('cost_numerator_minor')->nullable();
        });

        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->bigInteger('unit_cost_numerator_minor')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_movements', fn (Blueprint $table) => $table->dropColumn('unit_cost_numerator_minor'));
        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->dropColumn(['unit_price_minor', 'price_unit_qty', 'currency_code', 'fx_rate_numerator', 'fx_rate_denominator', 'fx_rate_kind', 'fx_pivot_currency', 'cost_numerator_minor']));
        Schema::table('materials', fn (Blueprint $table) => $table->dropColumn(['cost_numerator_minor', 'cost_denominator']));
        Schema::dropIfExists('material_shortages');
    }
};
