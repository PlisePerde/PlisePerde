<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Legal documents, their per-language versions and the acceptances stored with an order
 * (docs/04-database/schema/content.md SCN-08…SCN-10, cart-orders.md SCO-13). Approval evidence media and reviewer FKs stay as plain columns until the content screens arrive.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('legal_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->boolean('requires_order_acceptance')->default(false);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code_key', 'uq_legal_documents_code');
        });

        CheckedTable::create('legal_document_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('legal_document_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('version_no');
            $table->mediumText('body');
            $table->char('content_hash', 64)->collation('utf8mb4_0900_bin');
            $table->string('status', 32)->default('draft');
            $table->string('published_key', 100)->collation('utf8mb4_0900_bin')->nullable();
            $table->string('drafted_by', 32)->default('human');
            $table->dateTime('effective_at')->nullable();
            $table->string('approver_name', 150)->nullable();
            $table->string('approver_title', 100)->nullable();
            $table->unsignedBigInteger('approved_by_user_id')->nullable();
            $table->string('approval_note', 500)->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->dateTime('retired_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['legal_document_id', 'locale', 'version_no'], 'uq_legal_versions_doc_locale_no');
            $table->unique('published_key', 'uq_legal_versions_published');
            $table->foreign('legal_document_id', 'fk_legal_versions_document')->references('id')->on('legal_documents')->restrictOnDelete();
            $table->foreign('locale', 'fk_legal_versions_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('approved_by_user_id', 'fk_legal_versions_approver')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_legal_versions_status' => "status IN ('draft','in_legal_review','approved','published','retired')",
            'ck_legal_versions_approval' => "status NOT IN ('approved','published') OR (approved_at IS NOT NULL AND approver_name IS NOT NULL)",
            'ck_legal_versions_published_key' => "(status = 'published') = (published_key IS NOT NULL)",
        ]);

        CheckedTable::create('order_legal_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('legal_document_version_id');
            $table->char('rendered_hash', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('rendered_media_id')->nullable();
            $table->dateTime('accepted_at');
            $table->char('accepted_ip_hash', 64)->collation('utf8mb4_0900_bin')->nullable();

            $table->unique(['order_id', 'legal_document_version_id'], 'uq_ola_order_version');
            $table->foreign('order_id', 'fk_ola_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('legal_document_version_id', 'fk_ola_version')->references('id')->on('legal_document_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_legal_acceptances');
        Schema::dropIfExists('legal_document_versions');
        Schema::dropIfExists('legal_documents');
    }
};
