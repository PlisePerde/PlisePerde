<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inbox for non-payment webhooks: carrier tracking, SMS delivery reports (docs/04-database/schema/system.md, SSY-05, Q-24).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 32);
            $table->string('source_scope', 64)->collation('utf8mb4_0900_bin');
            $table->string('deduplication_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('event_type', 64);
            $table->string('external_object_id', 128)->nullable();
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

            $table->unique(['source', 'source_scope', 'deduplication_key'], 'uq_webhook_events_dedup');
            $table->index(['status', 'next_attempt_at', 'id'], 'ix_webhook_events_pending');
        }, [
            'ck_webhook_events_status' => "status IN ('received','processing','processed','failed','ignored')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_events');
    }
};
