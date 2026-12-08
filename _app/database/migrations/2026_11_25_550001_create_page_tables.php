<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CMS pages and their per-language texts (docs/04-database/schema/content.md §1, SCN-01, SCN-02). The address lives in
 * `slugs`; the body is a versioned block document kept for rendering only. Legal and home kinds are listed for the schema
 * but served by their own code (LegalPages, HomeController).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_pages_public_id');
            $table->string('kind', 32)->default('standard');
            $table->string('template_key', 64)->default('default');
            $table->unsignedBigInteger('legal_document_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->string('home_key', 16)->nullable();
            $table->dateTime('published_at')->nullable();
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->datetimes();

            $table->unique('home_key', 'uq_pages_home_key');
            $table->index(['status', 'kind'], 'ix_pages_status_kind');
            $table->foreign('legal_document_id', 'fk_pages_legal_document')->references('id')->on('legal_documents')->restrictOnDelete();
            $table->foreign('author_user_id', 'fk_pages_author')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_pages_kind' => "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing')",
            'ck_pages_status' => "status IN ('draft', 'published', 'archived')",
            'ck_pages_legal' => "(kind = 'legal') = (legal_document_id IS NOT NULL)",
            'ck_pages_home' => "(kind = 'home') = (home_key IS NOT NULL)",
            'ck_pages_published' => "status <> 'published' OR published_at IS NOT NULL",
        ]);

        CheckedTable::create('page_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('title', 255);
            $table->text('summary')->nullable();
            $table->json('content_blocks');
            $table->unsignedSmallInteger('content_version')->default(1);
            $table->boolean('is_ready')->default(false);
            $table->datetimes();

            $table->unique(['page_id', 'locale'], 'uq_page_translations_page_locale');
            $table->foreign('page_id', 'fk_page_translations_page')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('locale', 'fk_page_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_translations');
        Schema::dropIfExists('pages');
    }
};
