<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Counters of storefront 404s (docs/04-database/schema/system.md `not_found_hits`, SEO-43…45): one row per path, never any
 * IP address, user agent or user. Resolved rows can point at the redirect that fixed them.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('not_found_hits', function (Blueprint $table): void {
            $table->id();
            $table->char('path_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('path', 512)->collation('utf8mb4_0900_bin');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin')->nullable();
            $table->unsignedInteger('hit_count')->default(0);
            $table->unsignedInteger('bot_hit_count')->default(0);
            $table->dateTime('first_seen_at');
            $table->dateTime('last_seen_at');
            $table->string('last_referrer_host', 255)->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->unsignedBigInteger('redirect_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('path_key', 'uq_not_found_hits_path_key');
            $table->index(['resolved_at', 'hit_count'], 'ix_not_found_hits_resolved');
            $table->foreign('locale', 'fk_not_found_hits_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('redirect_id', 'fk_not_found_hits_redirect')->references('id')->on('redirects')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_hits');
    }
};
