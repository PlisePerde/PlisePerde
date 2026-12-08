<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * H-05: the SHA-256 of the uploaded file, so the same receipt shown for two orders is noticed. Older rows stay empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transfer_receipts', function (Blueprint $table): void {
            $table->char('content_sha256', 64)->nullable()->after('size_kb');
            $table->index('content_sha256', 'ix_bt_rcpt_content');
        });
    }

    public function down(): void
    {
        Schema::table('bank_transfer_receipts', function (Blueprint $table): void {
            $table->dropIndex('ix_bt_rcpt_content');
            $table->dropColumn('content_sha256');
        });
    }
};
