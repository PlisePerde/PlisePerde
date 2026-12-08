<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bank transfer payments and uploaded receipts (docs/04-database/schema/payments.md §3, SPY-08, SPY-09).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('bank_transfer_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('payment_attempt_id');
            $table->unsignedBigInteger('order_id');
            $table->string('bank_name_snapshot', 100);
            $table->string('account_holder_snapshot', 255);
            $table->string('iban_snapshot', 34);
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('amount_minor');
            $table->string('status', 32)->default('awaiting_transfer');
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('reminder_count')->default(0);
            $table->dateTime('last_reminded_at')->nullable();
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->dateTime('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('payment_attempt_id', 'uq_bt_pay_attempt');
            $table->index(['status', 'expires_at', 'id'], 'ix_bt_pay_status_expiry');
            $table->foreign('payment_attempt_id', 'fk_bt_pay_attempt')->references('id')->on('payment_attempts')->restrictOnDelete();
            $table->foreign(['order_id', 'currency_code'], 'fk_bt_pay_order')->references(['id', 'currency_code'])->on('orders')->restrictOnDelete();
            $table->foreign('decided_by_user_id', 'fk_bt_pay_decided_by')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bt_pay_status' => "status IN ('awaiting_transfer','transfer_received','approved','rejected','expired')",
            'ck_bt_pay_decided' => "(status IN ('approved','rejected')) = (decided_at IS NOT NULL)",
            'ck_bt_pay_amount' => 'amount_minor > 0',
        ]);

        CheckedTable::create('bank_transfer_receipts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('bank_transfer_payment_id');
            $table->string('uploaded_via', 32);
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->dateTime('uploaded_at');
            $table->string('note', 500)->nullable();

            $table->foreign('bank_transfer_payment_id', 'fk_bt_rcpt_payment')->references('id')->on('bank_transfer_payments')->restrictOnDelete();
            $table->foreign('media_id', 'fk_bt_rcpt_media')->references('id')->on('media')->restrictOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_bt_rcpt_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bt_rcpt_via' => "uploaded_via IN ('storefront','whatsapp','admin')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfer_receipts');
        Schema::dropIfExists('bank_transfer_payments');
    }
};
