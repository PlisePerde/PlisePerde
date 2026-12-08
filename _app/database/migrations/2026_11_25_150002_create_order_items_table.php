<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order lines with sale-time copies (docs/04-database/schema/cart-orders.md, SCO-06, SCO-08, SCO-14). bill_of_materials_id gets its FK with the production tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedSmallInteger('line_no');
            $table->string('item_kind', 32);
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id');
            $table->unsignedBigInteger('parent_order_item_id')->nullable();
            $table->char('configuration_hash', 64)->collation('utf8mb4_0900_bin');
            $table->string('sku_snapshot', 64);
            $table->string('product_title_snapshot', 255);
            $table->string('variant_title_snapshot', 255)->nullable();
            $table->json('options_snapshot')->nullable();
            $table->json('price_breakdown_snapshot');
            $table->string('pricing_strategy', 32);
            $table->unsignedInteger('width_mm')->nullable();
            $table->unsignedInteger('height_mm')->nullable();
            $table->unsignedBigInteger('billable_area_mm2')->nullable();
            $table->string('tax_class_code_snapshot', 64);
            $table->boolean('is_withdrawal_exempt')->default(false);
            $table->bigInteger('unit_price_snapshot_minor');
            $table->boolean('price_includes_tax');
            $table->unsignedInteger('quantity');
            $table->bigInteger('line_subtotal_minor');
            $table->bigInteger('discount_minor')->default(0);
            $table->bigInteger('net_minor');
            $table->bigInteger('tax_minor');
            $table->bigInteger('total_minor');
            $table->unsignedBigInteger('bill_of_materials_id')->nullable();
            $table->json('production_snapshot')->nullable();
            $table->json('warranty_snapshot')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique(['order_id', 'line_no'], 'uq_order_items_line');
            $table->unique(['order_id', 'id'], 'uq_order_items_order_id');
            $table->foreign('order_id', 'fk_order_items_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('parent_order_item_id', 'fk_order_items_parent')->references('id')->on('order_items')->restrictOnDelete();
            $table->foreign(['product_id', 'variant_id'], 'fk_order_items_variant')->references(['product_id', 'id'])->on('product_variants')->restrictOnDelete();
        }, [
            'ck_order_items_quantity' => 'quantity > 0',
            'ck_order_items_area' => 'billable_area_mm2 IS NULL OR billable_area_mm2 > 0',
            'ck_order_items_kind' => "item_kind IN ('made_to_measure','standard','service','fabric_sample')",
            'ck_order_items_size' => "(item_kind = 'made_to_measure') = (width_mm IS NOT NULL AND height_mm IS NOT NULL AND billable_area_mm2 IS NOT NULL) AND (item_kind = 'made_to_measure' OR (width_mm IS NULL AND height_mm IS NULL AND billable_area_mm2 IS NULL))",
            'ck_order_items_net' => 'net_minor = line_subtotal_minor - discount_minor',
            'ck_order_items_total' => 'total_minor = net_minor + tax_minor',
            'ck_order_items_discount' => 'discount_minor >= 0 AND discount_minor <= line_subtotal_minor',
            'ck_order_items_bom' => '(bill_of_materials_id IS NULL) = (production_snapshot IS NULL)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
