<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-code use counter and generation batch (KMP-30, docs/04-database/schema/marketing.md). A code without its own limit follows the
 * promotion's limit; a single-use code of a bulk batch carries `usage_limit = 1`. The application keeps `usage_count <= usage_limit`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotion_codes', function (Blueprint $table): void {
            $table->unsignedInteger('usage_limit')->nullable()->after('is_active');
            $table->unsignedInteger('usage_count')->default(0)->after('usage_limit');
            $table->string('batch_key', 64)->nullable()->after('usage_count');
            $table->index('batch_key', 'ix_promotion_codes_batch');
        });
    }

    public function down(): void
    {
        Schema::table('promotion_codes', function (Blueprint $table): void {
            $table->dropIndex('ix_promotion_codes_batch');
            $table->dropColumn(['usage_limit', 'usage_count', 'batch_key']);
        });
    }
};
