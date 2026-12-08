<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * KVKK / GDPR data-subject requests (docs/04-database/schema/system.md `privacy_requests`, SSY-10). Beyond the schema row, a guest
 * request keeps the contact address to answer and the hash of the e-mail verification link; the address is cleared when the request closes.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('privacy_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('subject_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('kind', 32);
            $table->string('status', 32)->default('received');
            $table->dateTime('verified_at')->nullable();
            $table->date('due_date');
            $table->dateTime('completed_at')->nullable();
            $table->unsignedBigInteger('export_media_id')->nullable();
            $table->json('erasure_scope_snapshot')->nullable();
            $table->unsignedBigInteger('handled_by_user_id')->nullable();
            $table->string('note', 1000)->nullable();
            $table->string('contact_email', 254)->nullable();
            $table->string('contact_locale', 10)->nullable();
            $table->string('description', 1000)->nullable();
            $table->char('verify_token_hash', 64)->collation('utf8mb4_0900_bin')->nullable();
            $table->dateTime('verify_expires_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique('public_id', 'uq_privacy_requests_public');
            $table->unique('verify_token_hash', 'uq_privacy_requests_token');
            $table->index(['status', 'due_date'], 'ix_privacy_requests_due');
            $table->index('subject_key', 'ix_privacy_requests_subject');
            $table->foreign('user_id', 'fk_privacy_requests_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('handled_by_user_id', 'fk_privacy_requests_handler')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_privacy_requests_kind' => "kind in ('export', 'erasure', 'rectification', 'objection')",
            'ck_privacy_requests_status' => "status in ('received', 'verifying', 'in_progress', 'completed', 'rejected')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_requests');
    }
};
