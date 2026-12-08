<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suppliers, purchase orders and goods receipts (docs/04-database/schema/inventory-production.md §3, SIP-07, SIP-08, SIP-13).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('name', 255);
            $table->string('tax_number', 20)->nullable();
            $table->string('contact_name', 200)->nullable();
            $table->string('email', 254)->nullable();
            $table->string('phone', 16)->nullable();
            $table->string('payment_terms', 255)->nullable();
            $table->unsignedSmallInteger('default_lead_days')->nullable();
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_suppliers_public_id');
            $table->foreign('currency_code', 'fk_suppliers_currency')->references('code')->on('currencies')->restrictOnDelete();
        });

        CheckedTable::create('supplier_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('material_id');
            $table->string('supplier_sku', 64)->nullable();
            $table->bigInteger('unit_price_minor');
            $table->bigInteger('price_unit_qty');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedSmallInteger('lead_days')->nullable();
            $table->bigInteger('min_order_qty')->nullable();
            $table->boolean('is_preferred')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['supplier_id', 'material_id'], 'uq_supplier_materials_pair');
            $table->foreign('supplier_id', 'fk_supplier_materials_supplier')->references('id')->on('suppliers')->restrictOnDelete();
            $table->foreign('material_id', 'fk_supplier_materials_material')->references('id')->on('materials')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_supplier_materials_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_supplier_materials_price' => 'unit_price_minor >= 0 AND price_unit_qty > 0',
        ]);

        CheckedTable::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('po_number', 32)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('supplier_id');
            $table->string('status', 32)->default('draft');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('currency_exponent');
            $table->bigInteger('subtotal_minor')->default(0);
            $table->bigInteger('tax_minor')->default(0);
            $table->bigInteger('total_minor')->default(0);
            $table->dateTime('ordered_at')->nullable();
            $table->date('expected_date')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_purchase_orders_public_id');
            $table->unique('po_number', 'uq_purchase_orders_number');
            $table->foreign('supplier_id', 'fk_purchase_orders_supplier')->references('id')->on('suppliers')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_purchase_orders_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_purchase_orders_creator')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_purchase_orders_status' => "status IN ('draft','sent','partially_received','received','cancelled')",
            'ck_purchase_orders_total' => 'total_minor = subtotal_minor + tax_minor AND subtotal_minor >= 0 AND tax_minor >= 0',
        ]);

        CheckedTable::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedSmallInteger('line_no');
            $table->unsignedBigInteger('material_id');
            $table->bigInteger('ordered_qty');
            $table->bigInteger('received_qty')->default(0);
            $table->bigInteger('unit_price_minor');
            $table->bigInteger('price_unit_qty');
            $table->bigInteger('line_total_minor');

            $table->unique(['purchase_order_id', 'line_no'], 'uq_po_items_line');
            $table->unique(['purchase_order_id', 'id'], 'uq_po_items_order_id');
            $table->foreign('purchase_order_id', 'fk_po_items_order')->references('id')->on('purchase_orders')->restrictOnDelete();
            $table->foreign('material_id', 'fk_po_items_material')->references('id')->on('materials')->restrictOnDelete();
        }, [
            'ck_po_items_qty' => 'ordered_qty > 0 AND received_qty >= 0 AND price_unit_qty > 0',
        ]);

        CheckedTable::create('goods_receipts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('purchase_order_id')->nullable();
            $table->string('receipt_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('delivery_note_number', 64)->nullable();
            $table->dateTime('received_at');
            $table->unsignedBigInteger('received_by_user_id')->nullable();
            $table->text('note')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique('public_id', 'uq_goods_receipts_public_id');
            $table->unique('receipt_key', 'uq_goods_receipts_key');
            $table->foreign('supplier_id', 'fk_goods_receipts_supplier')->references('id')->on('suppliers')->restrictOnDelete();
            $table->foreign('purchase_order_id', 'fk_goods_receipts_order')->references('id')->on('purchase_orders')->restrictOnDelete();
            $table->foreign('received_by_user_id', 'fk_goods_receipts_user')->references('id')->on('users')->nullOnDelete();
        });

        CheckedTable::create('goods_receipt_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('goods_receipt_id');
            $table->unsignedBigInteger('purchase_order_id')->nullable();
            $table->unsignedBigInteger('purchase_order_item_id')->nullable();
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('material_lot_id')->nullable();
            $table->bigInteger('quantity');

            $table->foreign('goods_receipt_id', 'fk_gr_items_receipt')->references('id')->on('goods_receipts')->restrictOnDelete();
            $table->foreign(['purchase_order_id', 'purchase_order_item_id'], 'fk_gr_items_po_item')->references(['purchase_order_id', 'id'])->on('purchase_order_items')->restrictOnDelete();
            $table->foreign('material_id', 'fk_gr_items_material')->references('id')->on('materials')->restrictOnDelete();
            $table->foreign('material_lot_id', 'fk_gr_items_lot')->references('id')->on('material_lots')->restrictOnDelete();
        }, [
            'ck_gr_items_qty' => 'quantity > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
        Schema::dropIfExists('goods_receipts');
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('supplier_materials');
        Schema::dropIfExists('suppliers');
    }
};
