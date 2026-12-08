<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shipments and their lines (docs/04-database/schema/cart-orders.md §4, SCO-11, SCO-15). label_media_id gets its FK with media use.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->string('status', 32)->default('created');
            $table->string('method', 32);
            $table->string('carrier_code', 32)->nullable();
            $table->string('tracking_number', 128)->nullable();
            $table->string('dispatch_key', 128)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('length_mm')->nullable();
            $table->unsignedInteger('width_mm')->nullable();
            $table->unsignedInteger('height_mm')->nullable();
            $table->unsignedInteger('weight_g')->nullable();
            $table->unsignedInteger('volumetric_divisor')->nullable();
            $table->bigInteger('shipping_cost_minor')->nullable();
            $table->unsignedBigInteger('label_media_id')->nullable();
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_shipments_public_id');
            $table->unique('dispatch_key', 'uq_shipments_dispatch_key');
            $table->unique(['order_id', 'id'], 'uq_shipments_order_id');
            $table->index(['carrier_code', 'tracking_number'], 'ix_shipments_tracking');
            $table->foreign('order_id', 'fk_shipments_order')->references('id')->on('orders')->restrictOnDelete();
        }, [
            'ck_shipments_status' => "status IN ('created','handed_over','in_transit','out_for_delivery','delivered','delivery_failed','returned_to_sender','cancelled')",
            'ck_shipments_method' => "method IN ('carrier','own_vehicle','installation_team')",
        ]);

        CheckedTable::create('shipment_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shipment_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedInteger('quantity');

            $table->unique(['shipment_id', 'order_item_id'], 'uq_shipment_items_item');
            $table->foreign(['order_id', 'shipment_id'], 'fk_shipment_items_shipment')->references(['order_id', 'id'])->on('shipments')->restrictOnDelete();
            $table->foreign(['order_id', 'order_item_id'], 'fk_shipment_items_order_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
        }, [
            'ck_shipment_items_quantity' => 'quantity > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_items');
        Schema::dropIfExists('shipments');
    }
};
