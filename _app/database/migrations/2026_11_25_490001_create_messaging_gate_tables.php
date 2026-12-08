<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commercial-message permission ledger, suppression list and delivery log (docs/04-database/schema/marketing.md §4,
 * docs/08-legal/iys.md IYS-09). Consent rows are append-only: a withdrawal is a new row, never an update (SMK-08);
 * the latest row per recipient and channel is the current state. Message bodies are never stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('consents', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('recipient_key', 254);
            $table->string('channel', 32);
            $table->string('purpose', 32)->default('marketing');
            $table->string('action', 32);
            $table->unsignedBigInteger('legal_document_version_id');
            $table->string('source', 32);
            $table->char('source_ip_hash', 64)->nullable();
            $table->string('iys_sync_status', 32)->default('not_applicable');
            $table->dateTime('iys_synced_at')->nullable();
            $table->string('iys_reference', 128)->nullable();
            $table->dateTime('occurred_at');

            $table->index(['recipient_key', 'channel', 'occurred_at', 'id'], 'ix_consents_recipient');
            $table->foreign('user_id', 'fk_consents_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('legal_document_version_id', 'fk_consents_version')->references('id')->on('legal_document_versions')->restrictOnDelete();
        }, [
            'ck_consents_channel' => "channel in ('email', 'sms', 'whatsapp', 'phone_call')",
            'ck_consents_action' => "action in ('granted', 'withdrawn')",
            'ck_consents_iys' => "iys_sync_status in ('pending', 'synced', 'failed', 'not_applicable')",
        ]);

        CheckedTable::create('suppression_list', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 32);
            $table->string('address_key', 254);
            $table->string('reason', 32);
            $table->dateTime('created_at');

            $table->unique(['channel', 'address_key'], 'uq_suppression_address');
        }, [
            'ck_suppression_reason' => "reason in ('unsubscribed', 'hard_bounce', 'complaint', 'invalid_number', 'manual')",
        ]);

        CheckedTable::create('message_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 32);
            $table->string('purpose', 32);
            $table->string('template_key', 64);
            $table->string('locale', 10);
            $table->string('recipient_key', 254)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->string('provider', 32);
            $table->string('provider_message_id', 128)->nullable();
            $table->string('status', 32);
            $table->string('error_code', 64)->nullable();
            $table->dateTime('queued_at');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('recipient_purged_at')->nullable();

            $table->unique(['provider', 'provider_message_id'], 'uq_message_logs_provider');
            $table->index(['recipient_key', 'queued_at'], 'ix_message_logs_recipient_day');
            $table->foreign('user_id', 'fk_message_logs_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('order_id', 'fk_message_logs_order')->references('id')->on('orders')->nullOnDelete();
        }, [
            'ck_message_logs_purpose' => "purpose in ('transactional', 'commercial')",
            'ck_message_logs_status' => "status in ('queued', 'sent', 'delivered', 'failed', 'bounced', 'opened', 'clicked')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('suppression_list');
        Schema::dropIfExists('consents');
    }
};
