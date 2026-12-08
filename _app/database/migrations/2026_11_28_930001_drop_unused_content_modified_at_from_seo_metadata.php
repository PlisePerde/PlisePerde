<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `seo_metadata.content_modified_at` was never written or read: the sitemap `lastmod` comes from `content_freshness` (SR-07), which
 * moves only when the indexed content changes. A second date that nobody keeps would only mislead (contract.md: forward change).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seo_metadata', function (Blueprint $table): void {
            $table->dropColumn('content_modified_at');
        });
    }

    public function down(): void
    {
        Schema::table('seo_metadata', function (Blueprint $table): void {
            $table->dateTime('content_modified_at')->nullable();
        });
    }
};
