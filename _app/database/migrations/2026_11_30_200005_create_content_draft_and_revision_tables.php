<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The unpublished draft of the home page (BN-01) and the saved versions of the home page, CMS pages and blog posts (BN-02,
 * BU-03, BV-03). A document holds every language together and carries its format version in the root key `v` (DBC-38).
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /** A document holds the blocks of every language, each of which may be 1 MiB (conventions.md section 9.1). */
    private const int DOCUMENT_BYTES = 8388608;

    public function up(): void
    {
        CheckedTable::create('content_drafts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->json('content_document');
            $table->unsignedBigInteger('saved_by_user_id')->nullable();
            $table->datetimes();

            $table->unique('page_id', 'uq_content_drafts_page');
            $table->foreign('page_id', 'fk_content_drafts_page')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('saved_by_user_id', 'fk_content_drafts_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_content_drafts_content_document_json' => $this->jsonRule('content_document'),
        ]);

        CheckedTable::create('content_revisions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('page_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->json('content_document');
            $table->char('content_sha256', 64)->collation('utf8mb4_0900_bin');
            $table->string('changed_locales', 120)->nullable();
            $table->string('origin', 16)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->dateTime('created_at');

            $table->unique('public_id', 'uq_content_revisions_public_id');
            $table->index(['page_id', 'id'], 'ix_content_revisions_page');
            $table->index(['post_id', 'id'], 'ix_content_revisions_post');
            $table->foreign('page_id', 'fk_content_revisions_page')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('post_id', 'fk_content_revisions_post')->references('id')->on('posts')->cascadeOnDelete();
            $table->foreign('author_user_id', 'fk_content_revisions_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_content_revisions_one_target' => '(page_id IS NOT NULL) + (post_id IS NOT NULL) = 1',
            'ck_content_revisions_origin' => "origin IN ('baseline', 'save', 'restore')",
            'ck_content_revisions_content_document_json' => $this->jsonRule('content_document'),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('content_revisions');
        Schema::dropIfExists('content_drafts');
    }

    private function jsonRule(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "json_valid({$column}) AND length(CAST({$column} AS BLOB)) <= ".self::DOCUMENT_BYTES
            : "JSON_STORAGE_SIZE({$column}) <= ".self::DOCUMENT_BYTES;
    }
};
