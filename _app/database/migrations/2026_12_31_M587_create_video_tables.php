<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The videos of the video page (spec 110, user decision 19.12.2026): a file of the media library or a link (YouTube, Vimeo,
 * Dailymotion, a direct address), with its cover and its text per language. At most one video is the featured one; the code keeps
 * that (toggling one off the others), the table only indexes it.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('videos', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_videos_public_id');
            $table->string('source', 16);
            $table->unsignedBigInteger('media_id')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('external_id', 64)->nullable();
            $table->string('external_hash', 32)->nullable();
            $table->unsignedBigInteger('poster_media_id')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->string('status', 16)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->datetimes();

            $table->index(['status', 'sort_order'], 'ix_videos_status_sort');
            $table->index(['source', 'external_id'], 'ix_videos_source_external');
            $table->foreign('media_id', 'fk_videos_media')->references('id')->on('media')->restrictOnDelete();
            $table->foreign('poster_media_id', 'fk_videos_poster_media')->references('id')->on('media')->nullOnDelete();
        }, [
            'ck_videos_source' => "source IN ('library', 'youtube', 'vimeo', 'dailymotion', 'link')",
            'ck_videos_status' => "status IN ('draft', 'published', 'archived')",
            'ck_videos_source_fields' => "(source = 'library') = (media_id IS NOT NULL) AND (source = 'library' OR source_url IS NOT NULL)",
            'ck_videos_published' => "status <> 'published' OR published_at IS NOT NULL",
        ]);

        CheckedTable::create('video_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('video_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('title', 160);
            $table->text('description')->nullable();
            $table->text('transcript')->nullable();
            $table->datetimes();

            $table->unique(['video_id', 'locale'], 'uq_video_translations_video_locale');
            $table->foreign('video_id', 'fk_video_translations_video')->references('id')->on('videos')->cascadeOnDelete();
            $table->foreign('locale', 'fk_video_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_translations');
        Schema::dropIfExists('videos');
    }
};
