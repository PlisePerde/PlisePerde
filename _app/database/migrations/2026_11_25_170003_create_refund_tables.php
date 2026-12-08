<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Money refunds (docs/04-database/schema/payments.md §4, SPY-10). return_id gets its FK with the returns tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('return_id')->nullable();
            $table->unsignedBigInteger('capture_operation_id');
            $table->unsignedBigInteger('refund_operation_id');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('amount_minor');
            $table->bigInteger('shipping_refund_minor')->default(0);
            $table->bigInteger('shipping_tax_refund_minor')->default(0);
            $table->string('reason_code', 32);
            $table->string('method', 32);
            $table->string('payee_name', 255)->nullable();
            $table->text('payee_iban')->nullable();
            $table->char('payee_iban_last4', 4)->nullable();
            $table->dateTime('manual_completed_at')->nullable();
            $table->unsignedBigInteger('manual_proof_media_id')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique('public_id', 'uq_refunds_public_id');
            $table->unique('refund_operation_id', 'uq_refunds_operation');
            $table->index('capture_operation_id', 'ix_refunds_capture');
            $table->foreign(['order_id', 'currency_code'], 'fk_refunds_order')->references(['id', 'currency_code'])->on('orders')->restrictOnDelete();
            $table->foreign('capture_operation_id', 'fk_refunds_capture')->references('id')->on('payment_operations')->restrictOnDelete();
            $table->foreign('refund_operation_id', 'fk_refunds_refund')->references('id')->on('payment_operations')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_refunds_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_refunds_amount' => 'amount_minor > 0',
            'ck_refunds_shipping_tax' => 'shipping_tax_refund_minor <= shipping_refund_minor',
            'ck_refunds_reason' => "reason_code IN ('return','cancellation','duplicate_capture','late_payment_compensation','goodwill')",
            'ck_refunds_method' => "method IN ('provider_api','manual_bank_transfer')",
            'ck_refunds_manual_iban' => "(method = 'manual_bank_transfer') = (payee_iban IS NOT NULL)",
        ]);

        CheckedTable::create('refund_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('refund_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedInteger('quantity')->nullable();
            $table->bigInteger('amount_minor');
            $table->bigInteger('tax_minor')->default(0);

            $table->unique(['refund_id', 'order_item_id'], 'uq_refund_items_item');
            $table->foreign('refund_id', 'fk_refund_items_refund')->references('id')->on('refunds')->restrictOnDelete();
            $table->foreign(['order_id', 'order_item_id'], 'fk_refund_items_order_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
        }, [
            'ck_refund_items_amount' => 'amount_minor > 0 AND tax_minor >= 0 AND tax_minor <= amount_minor',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');
        Schema::dropIfExists('refunds');
    }
};
