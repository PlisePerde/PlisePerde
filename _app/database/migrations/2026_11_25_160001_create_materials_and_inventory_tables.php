<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Material stock without locations (docs/04-database/schema/inventory-production.md, SIP-01…SIP-07, SIP-14).
 * supplier_id on lots and the movement links to goods receipts, production jobs and returns get their FKs with those tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('materials', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('name', 255);
            $table->string('kind', 32);
            $table->string('unit', 32);
            $table->boolean('has_lot_tracking')->default(false);
            $table->bigInteger('low_stock_threshold_qty')->nullable();
            $table->bigInteger('critical_stock_threshold_qty')->nullable();
            $table->unsignedInteger('default_waste_bp')->default(0);
            $table->unsignedInteger('roll_width_mm')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code_key', 'uq_materials_code');
        }, [
            'ck_materials_unit' => "unit IN ('mm','mm2','piece')",
            'ck_materials_kind' => "kind IN ('fabric','profile','mechanism','component','accessory','packaging','finished_good')",
            'ck_materials_waste' => 'default_waste_bp BETWEEN 0 AND 10000',
            'ck_materials_thresholds' => 'critical_stock_threshold_qty IS NULL OR low_stock_threshold_qty IS NULL OR critical_stock_threshold_qty <= low_stock_threshold_qty',
        ]);

        CheckedTable::create('material_lots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->string('lot_code', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->bigInteger('received_qty');
            $table->bigInteger('on_hand_qty');
            $table->string('shade_note', 255)->nullable();
            $table->dateTime('received_at');
            $table->boolean('is_closed')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['material_id', 'lot_code'], 'uq_material_lots_code');
            $table->unique(['material_id', 'id'], 'uq_material_lots_material_id');
            $table->foreign('material_id', 'fk_material_lots_material')->references('id')->on('materials')->restrictOnDelete();
        }, [
            'ck_material_lots_qty' => 'on_hand_qty >= 0 AND received_qty > 0',
        ]);

        CheckedTable::create('inventory_levels', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->bigInteger('on_hand_qty')->default(0);
            $table->bigInteger('reserved_qty')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('material_id', 'uq_inventory_levels_material');
            $table->unique(['material_id', 'id'], 'uq_inventory_levels_material_id');
            $table->foreign('material_id', 'fk_inventory_levels_material')->references('id')->on('materials')->restrictOnDelete();
        }, [
            'ck_inventory_levels_on_hand' => 'on_hand_qty >= 0',
            'ck_inventory_levels_reserved' => 'reserved_qty >= 0 AND reserved_qty <= on_hand_qty',
        ]);

        CheckedTable::create('inventory_reservations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('inventory_level_id');
            $table->bigInteger('quantity');
            $table->bigInteger('consumed_qty')->default(0);
            $table->bigInteger('released_qty')->default(0);
            $table->dateTime('expires_at');
            $table->dateTime('allocated_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['order_item_id', 'inventory_level_id'], 'uq_inv_res_item_level');
            $table->index(['allocated_at', 'closed_at', 'expires_at', 'id'], 'ix_inv_res_expiry');
            $table->foreign(['order_id', 'order_item_id'], 'fk_inv_res_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
            $table->foreign('inventory_level_id', 'fk_inv_res_level')->references('id')->on('inventory_levels')->restrictOnDelete();
        }, [
            'ck_inv_res_quantity' => 'quantity > 0',
            'ck_inv_res_parts' => 'consumed_qty >= 0 AND released_qty >= 0 AND consumed_qty + released_qty <= quantity',
            'ck_inv_res_closed' => '(consumed_qty + released_qty = quantity) = (closed_at IS NOT NULL)',
        ]);

        CheckedTable::create('inventory_movements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('inventory_level_id');
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('material_lot_id')->nullable();
            $table->unsignedBigInteger('reservation_id')->nullable();
            $table->string('operation_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('reason', 32);
            $table->bigInteger('delta_on_hand')->default(0);
            $table->bigInteger('delta_reserved')->default(0);
            $table->unsignedBigInteger('goods_receipt_item_id')->nullable();
            $table->unsignedBigInteger('production_job_id')->nullable();
            $table->unsignedBigInteger('return_item_id')->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->dateTime('occurred_at');
            $table->dateTime('created_at')->nullable();

            $table->unique('operation_key', 'uq_inv_mov_operation');
            $table->index(['material_id', 'occurred_at', 'id'], 'ix_inv_mov_material_time');
            $table->foreign(['material_id', 'inventory_level_id'], 'fk_inv_mov_level')->references(['material_id', 'id'])->on('inventory_levels')->restrictOnDelete();
            $table->foreign(['material_id', 'material_lot_id'], 'fk_inv_mov_lot')->references(['material_id', 'id'])->on('material_lots')->restrictOnDelete();
            $table->foreign('reservation_id', 'fk_inv_mov_reservation')->references('id')->on('inventory_reservations')->restrictOnDelete();
            $table->foreign('actor_user_id', 'fk_inv_mov_actor')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_inv_mov_reason' => "reason IN ('opening_balance','goods_receipt','reservation','reservation_release','production_issue','production_waste','count_adjustment','return_restock','salvage_adjustment','supplier_return')",
            'ck_inv_mov_delta' => 'delta_on_hand <> 0 OR delta_reserved <> 0',
        ]);

        CheckedTable::create('stock_alerts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('material_id');
            $table->string('level', 32);
            $table->bigInteger('on_hand_qty_at_open');
            $table->bigInteger('available_qty_at_open');
            $table->string('status', 32)->default('open');
            $table->string('active_key', 160)->collation('utf8mb4_0900_bin')->nullable();
            $table->dateTime('opened_at');
            $table->dateTime('seen_at')->nullable();
            $table->unsignedBigInteger('seen_by_user_id')->nullable();
            $table->dateTime('resolved_at')->nullable();

            $table->unique('active_key', 'uq_stock_alerts_active');
            $table->foreign('material_id', 'fk_stock_alerts_material')->references('id')->on('materials')->restrictOnDelete();
            $table->foreign('seen_by_user_id', 'fk_stock_alerts_seen_by')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_stock_alerts_level' => "level IN ('low','critical')",
            'ck_stock_alerts_status' => "status IN ('open','seen','resolved')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('inventory_levels');
        Schema::dropIfExists('material_lots');
        Schema::dropIfExists('materials');
    }
};
