<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A permission a staff member records for a customer needs written proof (IYS-10): the proof file's path and hash sit on the
 * ledger row it justifies. Both stay empty for permissions the person gave themselves.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consents', function (Blueprint $table): void {
            $table->string('evidence_path', 255)->nullable()->after('source_ip_hash');
            $table->char('evidence_sha256', 64)->nullable()->after('evidence_path');
        });
    }

    public function down(): void
    {
        Schema::table('consents', function (Blueprint $table): void {
            $table->dropColumn(['evidence_path', 'evidence_sha256']);
        });
    }
};
