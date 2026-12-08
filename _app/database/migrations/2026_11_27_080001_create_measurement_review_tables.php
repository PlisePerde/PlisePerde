<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The on-site measurement a team entered and the admin's decision on it (Q-48, HZM-13, docs/04-database/schema/cart-orders.md §9).
 * The original line copy and the old cut sheet are kept on the item row, so the sale-time figures stay traceable (SCO-14).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('measurement_reviews', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->unsignedBigInteger('recorded_by_user_id')->nullable();
            $table->dateTime('recorded_at');
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('balance_minor')->default(0);
            $table->string('balance_state', 32)->default('none');
            $table->dateTime('balance_settled_at')->nullable();
            $table->char('refund_public_id', 26)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_measurement_reviews_public_id');
            $table->unique('appointment_id', 'uq_measurement_reviews_appointment');
            $table->index(['status', 'id'], 'ix_measurement_reviews_status');
            $table->index(['order_id', 'status'], 'ix_measurement_reviews_order');
            $table->foreign('order_id', 'fk_measurement_reviews_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('appointment_id', 'fk_measurement_reviews_appointment')->references('id')->on('appointments')->restrictOnDelete();
            $table->foreign('recorded_by_user_id', 'fk_measurement_reviews_recorder')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('decided_by_user_id', 'fk_measurement_reviews_decider')->references('id')->on('users')->restrictOnDelete();
        }, [
            'ck_measurement_reviews_status' => "status IN ('pending','approved','kept_customer','remeasure')",
            'ck_measurement_reviews_decided' => "(status = 'pending') = (decided_at IS NULL)",
            'ck_measurement_reviews_balance' => "balance_state IN ('none','payment_requested','received','refund_pending','refunded')",
        ]);

        CheckedTable::create('measurement_review_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('measurement_review_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedInteger('customer_width_mm');
            $table->unsignedInteger('customer_height_mm');
            $table->unsignedInteger('team_width_mm');
            $table->unsignedInteger('team_height_mm');
            $table->bigInteger('old_total_minor')->nullable();
            $table->bigInteger('new_total_minor')->nullable();
            $table->json('original_line')->nullable();
            $table->json('previous_cut_sheet')->nullable();

            $table->unique(['measurement_review_id', 'order_item_id'], 'uq_measurement_items_line');
            $table->index('order_item_id', 'ix_measurement_items_order_item');
            $table->foreign('measurement_review_id', 'fk_measurement_items_review')->references('id')->on('measurement_reviews')->restrictOnDelete();
            $table->foreign('order_item_id', 'fk_measurement_items_order_item')->references('id')->on('order_items')->restrictOnDelete();
        }, [
            'ck_measurement_items_size' => 'customer_width_mm > 0 AND customer_height_mm > 0 AND team_width_mm > 0 AND team_height_mm > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('measurement_review_items');
        Schema::dropIfExists('measurement_reviews');
    }
};
