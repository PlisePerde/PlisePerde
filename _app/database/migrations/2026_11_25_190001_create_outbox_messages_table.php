<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transactional outbox (docs/04-database/schema/system.md, SSY-01…SSY-04): written in the same transaction as the business change.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('outbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->char('event_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('topic', 64);
            $table->string('aggregate_key', 128)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('aggregate_version')->nullable();
            $table->unsignedSmallInteger('payload_version')->default(1);
            $table->json('payload');
            $table->dateTime('available_at');
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->char('lease_token', 26)->nullable();
            $table->dateTime('lease_expires_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique('event_id', 'uq_outbox_messages_event');
            $table->index(['published_at', 'available_at', 'id'], 'ix_outbox_messages_pending');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
    }
};
