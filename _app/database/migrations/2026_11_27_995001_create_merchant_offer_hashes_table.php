<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What was last handed to the Merchant API per feed and offer (a content hash), so a cache clear cannot make the shop forget
 * its offers and leave the ones that left the feed listed at Google (ADR-0028).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('merchant_offer_hashes', function (Blueprint $table): void {
            $table->id();
            $table->string('feed_key', 64);
            $table->string('offer_id', 128)->collation('utf8mb4_0900_bin');
            $table->char('content_hash', 40);
            $table->dateTime('sent_at');

            $table->unique(['feed_key', 'offer_id'], 'uq_merchant_offer_hashes_offer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merchant_offer_hashes');
    }
};
