<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the indexed content of one address last really changed (SR-07): a fingerprint of the listed fields per target and language,
 * and the moment it last changed. The sitemap `lastmod`, the Markdown mirror and the Last-Modified headers read it, so a column
 * that is not part of the content (or an exchange rate) never advances the date.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('content_freshness', function (Blueprint $table): void {
            $table->id();
            $table->string('target_type', 16);
            $table->string('target_key', 64);
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->char('fingerprint', 64);
            $table->dateTime('modified_at');
            $table->datetimes();

            $table->unique(['target_type', 'target_key', 'locale'], 'uq_content_freshness_target');
            $table->foreign('locale', 'fk_content_freshness_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
            'ck_content_freshness_type' => "target_type IN ('product','category','page','post','route','legal')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('content_freshness');
    }
};
