<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_document_versions', function (Blueprint $table): void {
            // The lawyer's signed approval (PDF or scan) kept on the private disk, with its hash (YSL-05, AC-LEG; ADR 0135).
            $table->string('approval_proof_path', 255)->nullable()->after('approval_note');
            $table->char('approval_proof_sha256', 64)->nullable()->after('approval_proof_path');
        });
    }

    public function down(): void
    {
        Schema::table('legal_document_versions', function (Blueprint $table): void {
            $table->dropColumn(['approval_proof_path', 'approval_proof_sha256']);
        });
    }
};
