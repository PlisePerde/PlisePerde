<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The offers the Merchant API refused, kept until they are accepted or leave the feed (TK-1373, ADR-0692): the refused content hash,
 * the last message, how many times it was tried and when it may be tried again, so a cache clear cannot lose the list and a refused
 * offer is not sent again and again. Additive. docs/04-database/schema/marketing.md (merchant_offer_failures).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('merchant_offer_failures', function (Blueprint $table): void {
            $table->id();
            $table->string('feed_key', 64);
            $table->string('offer_id', 128)->collation('utf8mb4_0900_bin');
            $table->char('content_hash', 40);
            $table->string('message', 500);
            $table->unsignedInteger('attempts');
            $table->dateTime('first_failed_at');
            $table->dateTime('last_failed_at');
            $table->dateTime('next_retry_at');

            $table->unique(['feed_key', 'offer_id'], 'uq_merchant_offer_failures_offer');
            $table->index(['feed_key', 'next_retry_at'], 'ix_merchant_offer_failures_retry');
        }, [
            'ck_merchant_offer_failures_attempts' => 'attempts >= 1',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_offer_failures');
    }
};
