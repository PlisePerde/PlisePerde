<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * URLs waiting to be announced to IndexNow (docs/07-seo-geo/sitemap-robots.md SR-21…SR-23). `pending_key` is the URL digest
 * while the URL is unsent and NULL afterwards, so a URL waits once per window and may be queued again after it was sent.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('indexnow_urls', function (Blueprint $table): void {
            $table->id();
            $table->string('url', 2000);
            $table->char('pending_key', 64)->nullable();
            $table->dateTime('queued_at');
            $table->dateTime('next_attempt_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('sent_at')->nullable();
            $table->string('last_status', 32)->nullable();

            $table->unique('pending_key', 'uq_indexnow_pending');
            $table->index(['sent_at', 'next_attempt_at'], 'ix_indexnow_due');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indexnow_urls');
    }
};
