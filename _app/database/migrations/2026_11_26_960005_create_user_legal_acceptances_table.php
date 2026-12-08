<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The membership agreement a person accepted when registering (YSL-17, Q-120 recommended default: a table of its own, like
 * `order_legal_acceptances` for orders). IP address and browser are kept only as keyed hashes.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('user_legal_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('legal_document_version_id');
            $table->dateTime('accepted_at');
            $table->char('accepted_ip_hash', 64)->nullable();
            $table->char('accepted_user_agent_hash', 64)->nullable();

            $table->unique(['user_id', 'legal_document_version_id'], 'uq_ula_user_version');
            $table->foreign('user_id', 'fk_ula_user')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('legal_document_version_id', 'fk_ula_version')->references('id')->on('legal_document_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_legal_acceptances');
    }
};
