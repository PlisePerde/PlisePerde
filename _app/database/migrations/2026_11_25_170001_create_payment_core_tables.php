<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payment attempts, operations, provider effects and the webhook inbox (docs/04-database/schema/payments.md, SPY-01…SPY-08).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedSmallInteger('attempt_no');
            $table->string('provider', 32);
            $table->string('provider_scope', 64)->collation('utf8mb4_0900_bin');
            $table->string('provider_payment_id', 128)->collation('utf8mb4_0900_bin')->nullable();
            $table->string('provider_conversation_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('status', 32)->default('pending');
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('installment_count')->default(1);
            $table->bigInteger('installment_fee_minor')->default(0);
            $table->string('failure_code', 64)->nullable();
            $table->string('failure_message_key', 128)->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['order_id', 'attempt_no'], 'uq_payment_attempts_order_no');
            $table->unique(['provider', 'provider_scope', 'provider_payment_id'], 'uq_payment_attempts_provider_payment');
            $table->unique(['provider', 'provider_scope', 'provider_conversation_key'], 'uq_payment_attempts_conversation');
            $table->foreign(['order_id', 'currency_code'], 'fk_payment_attempts_order')->references(['id', 'currency_code'])->on('orders')->restrictOnDelete();
        }, [
            'ck_payment_attempts_status' => "status IN ('pending','requires_action','processing','succeeded','failed','unknown','cancelled','expired')",
            'ck_payment_attempts_amount' => 'amount_minor > 0',
            'ck_payment_attempts_installment' => 'installment_count >= 1 AND installment_fee_minor >= 0',
        ]);

        CheckedTable::create('payment_operations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('payment_attempt_id');
            $table->string('kind', 32);
            $table->string('operation_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('idempotency_key', 128)->collation('utf8mb4_0900_bin')->nullable();
            $table->bigInteger('amount_minor');
            $table->string('status', 32)->default('pending');
            $table->char('lease_token', 26)->nullable();
            $table->dateTime('lease_expires_at')->nullable();
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->string('last_error_code', 64)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('operation_key', 'uq_pay_op_operation');
            $table->unique('idempotency_key', 'uq_pay_op_idempotency');
            $table->unique(['payment_attempt_id', 'id'], 'uq_pay_op_attempt_id');
            $table->index(['status', 'lease_expires_at', 'id'], 'ix_pay_op_pending');
            $table->index(['payment_attempt_id', 'kind', 'status'], 'ix_pay_op_attempt_kind');
            $table->foreign('payment_attempt_id', 'fk_pay_op_attempt')->references('id')->on('payment_attempts')->restrictOnDelete();
        }, [
            'ck_pay_op_kind' => "kind IN ('create','capture','refund','void')",
            'ck_pay_op_status' => "status IN ('pending','processing','succeeded','failed','unknown')",
            'ck_pay_op_amount' => 'amount_minor > 0',
            'ck_pay_op_resolved' => "(status IN ('succeeded','failed')) = (resolved_at IS NOT NULL)",
        ]);

        CheckedTable::create('payment_provider_effects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('payment_operation_id');
            $table->string('provider', 32);
            $table->string('provider_scope', 64)->collation('utf8mb4_0900_bin');
            $table->string('effect_kind', 32);
            $table->string('provider_effect_key', 128)->collation('utf8mb4_0900_bin');
            $table->bigInteger('amount_minor');
            $table->string('observed_via', 32);
            $table->dateTime('observed_at');

            $table->unique('payment_operation_id', 'uq_pay_eff_operation');
            $table->unique(['provider', 'provider_scope', 'effect_kind', 'provider_effect_key'], 'uq_pay_eff_provider_key');
            $table->foreign('payment_operation_id', 'fk_pay_eff_operation')->references('id')->on('payment_operations')->restrictOnDelete();
        }, [
            'ck_pay_eff_kind' => "effect_kind IN ('capture','refund','manual_capture','manual_refund','chargeback')",
            'ck_pay_eff_via' => "observed_via IN ('sync_response','webhook','reconciliation','admin')",
            'ck_pay_eff_amount' => 'amount_minor > 0',
        ]);

        CheckedTable::create('payment_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_scope', 64)->collation('utf8mb4_0900_bin');
            $table->string('deduplication_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('event_type', 64);
            $table->string('provider_object_id', 128)->nullable();
            $table->dateTime('received_at');
            $table->dateTime('occurred_at')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->string('status', 32)->default('received');
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->dateTime('next_attempt_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->json('verified_payload')->nullable();
            $table->unsignedSmallInteger('payload_version')->default(1);
            $table->dateTime('payload_purged_at')->nullable();

            $table->unique(['provider', 'provider_scope', 'deduplication_key'], 'uq_pay_whk_dedup');
            $table->index(['status', 'next_attempt_at', 'id'], 'ix_pay_whk_pending');
        }, [
            'ck_pay_whk_status' => "status IN ('received','processing','processed','failed','ignored')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_provider_effects');
        Schema::dropIfExists('payment_operations');
        Schema::dropIfExists('payment_attempts');
    }
};
