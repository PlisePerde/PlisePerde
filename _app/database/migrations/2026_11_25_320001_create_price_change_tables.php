<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bulk price changes (docs/06-panels/blueprints/admin-bulk-price.md, T-3.8.02): one batch row per change with the
 * old and new value of every touched price, so a change can be previewed, scheduled and undone.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('price_change_batches', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('status', 32);
            $table->string('mode', 32);
            $table->bigInteger('value');
            $table->boolean('include_option_overrides')->default(false);
            $table->json('product_ids');
            $table->string('note', 500)->nullable();
            $table->dateTime('run_at')->nullable();
            $table->dateTime('applied_at')->nullable();
            $table->dateTime('reverted_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_price_change_batches_public_id');
            $table->foreign('created_by_user_id', 'fk_price_change_batches_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_price_change_batches_status' => "status IN ('scheduled','applied','reverted','failed')",
            'ck_price_change_batches_mode' => "mode IN ('percent','fixed')",
            'ck_price_change_batches_include' => 'include_option_overrides IN (0, 1)',
        ]);

        CheckedTable::create('price_change_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('batch_id');
            $table->string('target_type', 32);
            $table->unsignedBigInteger('target_id');
            $table->unsignedBigInteger('product_id');
            $table->bigInteger('old_minor');
            $table->bigInteger('new_minor');

            $table->unique(['batch_id', 'target_type', 'target_id'], 'uq_price_change_items_target');
            $table->foreign('batch_id', 'fk_price_change_items_batch')->references('id')->on('price_change_batches')->restrictOnDelete();
        }, [
            'ck_price_change_items_target' => "target_type IN ('variant','matrix_cell','option_override')",
            'ck_price_change_items_amounts' => 'old_minor >= 0 AND new_minor >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('price_change_items');
        Schema::dropIfExists('price_change_batches');
    }
};
