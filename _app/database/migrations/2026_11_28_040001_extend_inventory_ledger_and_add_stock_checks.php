<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reverse movements (STK-11), the reorder level of a material (SAT-22 formula) and stock count sessions (STK-35).
 * docs/04-database/schema/inventory-production.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->unsignedBigInteger('reverses_movement_id')->nullable();
            $table->unique('reverses_movement_id', 'uq_inv_mov_reverses');
        });

        Schema::table('materials', function (Blueprint $table): void {
            $table->bigInteger('reorder_level_qty')->nullable();
        });

        CheckedTable::create('stock_count_sessions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('status', 16)->collation('utf8mb4_0900_bin')->default('open');
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('started_by_user_id')->nullable();
            $table->unsignedBigInteger('closed_by_user_id')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_stock_count_sessions_public_id');
            $table->foreign('started_by_user_id', 'fk_stock_count_started_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('closed_by_user_id', 'fk_stock_count_closed_by')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_stock_count_sessions_status' => "status IN ('open','approved','cancelled')",
        ]);

        CheckedTable::create('stock_count_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('stock_count_session_id');
            $table->unsignedBigInteger('material_id');
            $table->unsignedBigInteger('material_lot_id')->nullable();
            $table->string('line_key', 64)->collation('utf8mb4_0900_bin');
            $table->bigInteger('counted_qty');
            $table->bigInteger('expected_qty_at_approval')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['stock_count_session_id', 'line_key'], 'uq_stock_count_lines_target');
            $table->foreign('stock_count_session_id', 'fk_stock_count_lines_session')->references('id')->on('stock_count_sessions')->restrictOnDelete();
            $table->foreign('material_id', 'fk_stock_count_lines_material')->references('id')->on('materials')->restrictOnDelete();
            $table->foreign('material_lot_id', 'fk_stock_count_lines_lot')->references('id')->on('material_lots')->restrictOnDelete();
        }, [
            'ck_stock_count_lines_counted' => 'counted_qty >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_count_lines');
        Schema::dropIfExists('stock_count_sessions');
        Schema::table('materials', fn (Blueprint $table) => $table->dropColumn('reorder_level_qty'));
        Schema::table('inventory_movements', function (Blueprint $table): void {
            $table->dropUnique('uq_inv_mov_reverses');
            $table->dropColumn('reverses_movement_id');
        });
    }
};
