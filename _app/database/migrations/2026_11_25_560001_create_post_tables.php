<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog posts and their per-language texts (docs/04-database/schema/content.md §1, SCN-01, SCN-02). Author and dates are
 * kept because the post page must show them (E-E-A-T). The cover image waits for the media library screen.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_posts_public_id');
            $table->string('status', 32)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('content_updated_at')->nullable();
            $table->unsignedBigInteger('author_user_id')->nullable();
            $table->boolean('is_cornerstone')->default(false);
            $table->datetimes();

            $table->index(['status', 'published_at'], 'ix_posts_status_published');
            $table->foreign('author_user_id', 'fk_posts_author')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_posts_status' => "status IN ('draft', 'published', 'archived')",
            'ck_posts_published' => "status <> 'published' OR published_at IS NOT NULL",
        ]);

        CheckedTable::create('post_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('title', 255);
            $table->text('excerpt')->nullable();
            $table->json('content_blocks');
            $table->unsignedSmallInteger('content_version')->default(1);
            $table->unsignedTinyInteger('reading_minutes')->nullable();
            $table->boolean('is_ready')->default(false);
            $table->datetimes();

            $table->unique(['post_id', 'locale'], 'uq_post_translations_post_locale');
            $table->foreign('post_id', 'fk_post_translations_post')->references('id')->on('posts')->cascadeOnDelete();
            $table->foreign('locale', 'fk_post_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_translations');
        Schema::dropIfExists('posts');
    }
};
