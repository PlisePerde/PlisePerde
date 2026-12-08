<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Supplier tax office (SAT-01), pack multiple (SAT-04), order line expected date and cancelled rest (SAT-09, SAT-10),
 * the exchange rate date mark of a receipt line (SAT-28) and receipt reversal (SAT-21). docs/04-database/schema/inventory-production.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('suppliers', fn (Blueprint $table) => $table->string('tax_office', 150)->nullable());
        Schema::table('supplier_materials', fn (Blueprint $table) => $table->bigInteger('pack_qty')->nullable());
        Schema::table('purchase_order_items', function (Blueprint $table): void {
            $table->bigInteger('cancelled_qty')->default(0);
            $table->date('expected_date')->nullable();
        });
        Schema::table('goods_receipts', function (Blueprint $table): void {
            $table->dateTime('reversed_at')->nullable();
            $table->unsignedBigInteger('reversed_by_user_id')->nullable();
            $table->string('reversal_reason', 500)->nullable();
        });
        Schema::table('goods_receipt_items', function (Blueprint $table): void {
            $table->date('fx_rate_date')->nullable();
            $table->boolean('is_fx_rate_stale')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->dropColumn(['fx_rate_date', 'is_fx_rate_stale']));
        Schema::table('purchase_order_items', fn (Blueprint $table) => $table->dropColumn(['cancelled_qty', 'expected_date']));
        Schema::table('supplier_materials', fn (Blueprint $table) => $table->dropColumn('pack_qty'));
        Schema::table('suppliers', fn (Blueprint $table) => $table->dropColumn('tax_office'));
    }
};
