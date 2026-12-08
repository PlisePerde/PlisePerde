<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Return requests and their lines (docs/04-database/schema/cart-orders.md §4, SCO-11, SCO-15). exchange_order_id keeps no FK until exchanges are built;
 * inspected_by_user_id and photo media link when the review screens arrive.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('returns', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('status', 32)->default('requested');
            $table->string('reason_code', 32);
            $table->text('customer_note')->nullable();
            $table->string('return_shipping_code', 64)->nullable();
            $table->unsignedBigInteger('exchange_order_id')->nullable();
            $table->boolean('is_late')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('requested_at');
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_returns_public_id');
            $table->unique(['order_id', 'id'], 'uq_returns_order_id');
            $table->foreign('order_id', 'fk_returns_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('user_id', 'fk_returns_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_returns_status' => "status IN ('requested','under_review','info_requested','approved','rejected','awaiting_shipment','received','inspected','refund_pending','refunded','exchanged','cancelled_by_customer','closed')",
            'ck_returns_reason' => "reason_code IN ('defective','damaged_in_transit','wrong_item','wrong_size','withdrawal')",
            'ck_returns_closed' => "(closed_at IS NOT NULL) = (status = 'closed')",
        ]);

        CheckedTable::create('return_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('return_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedInteger('quantity');
            $table->string('inspection_result', 32)->nullable();
            $table->dateTime('inspected_at')->nullable();
            $table->unsignedBigInteger('inspected_by_user_id')->nullable();

            $table->unique(['return_id', 'order_item_id'], 'uq_return_items_item');
            $table->foreign(['order_id', 'return_id'], 'fk_return_items_return')->references(['order_id', 'id'])->on('returns')->restrictOnDelete();
            $table->foreign(['order_id', 'order_item_id'], 'fk_return_items_order_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
            $table->foreign('inspected_by_user_id', 'fk_return_items_inspector')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_return_items_quantity' => 'quantity > 0',
            'ck_return_items_result' => "inspection_result IS NULL OR inspection_result IN ('resellable','defective','scrap')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('return_items');
        Schema::dropIfExists('returns');
    }
};
