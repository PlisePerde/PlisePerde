<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customer documents that were sent or handed out, kept as unchangeable private files with their hash (documents.md §6,
 * DOK-30, DOK-32). One file per record, type, language and version.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('generated_documents', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('documentable_type', 32);
            $table->unsignedBigInteger('documentable_id');
            $table->string('type', 32);
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('variant_key', 40)->default('');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('storage_key', 255)->nullable();
            $table->char('sha256', 64)->collation('utf8mb4_0900_bin');
            $table->string('file_name', 190);
            $table->dateTime('generated_at');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('purged_at')->nullable();

            $table->unique('public_id', 'uq_generated_documents_public_id');
            $table->unique(['documentable_type', 'documentable_id', 'type', 'locale', 'variant_key'], 'uq_generated_documents_subject');
            $table->index(['type', 'generated_at'], 'ix_generated_documents_type_time');
            $table->index('user_id', 'ix_generated_documents_user');
            $table->foreign('user_id', 'fk_generated_documents_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_generated_documents_type' => "type IN ('order_confirmation','warranty_certificate','delivery_receipt','quote','project_quote')",
            'ck_generated_documents_subject' => "documentable_type IN ('order','appointment','quote','project_request')",
            'ck_generated_documents_file' => '(storage_key IS NULL) = (purged_at IS NOT NULL)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
    }
};
