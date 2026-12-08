<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Redirects and gone markers (docs/04-database/schema/core.md): chains and loops are prevented in RedirectManager.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin')->nullable();
            $table->string('source_path', 512)->collation('utf8mb4_0900_bin');
            $table->string('target_path', 512)->collation('utf8mb4_0900_bin')->nullable();
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->string('reason', 32);
            $table->unsignedInteger('hit_count')->default(0);
            $table->dateTime('last_hit_at')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('source_path', 'uq_redirects_source_path');
            $table->foreign('locale', 'fk_redirects_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_redirects_user')->references('id')->on('users')->restrictOnDelete();
        }, [
            'ck_redirects_status_code' => 'status_code IN (301, 302, 410)',
            'ck_redirects_gone_target' => '(status_code = 410) = (target_path IS NULL)',
            'ck_redirects_not_self' => 'target_path IS NULL OR source_path <> target_path',
            'ck_redirects_reason' => "reason IN ('slug_changed', 'manual', 'product_removed')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
