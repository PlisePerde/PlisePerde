<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Library tags (content-media.md ICR-44) and the archive timestamp (ICR-45): an archived file stays on the pages that use it and
 * only leaves the default list and the pickers.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media', function (Blueprint $table): void {
            $table->dateTime('archived_at')->nullable();
        });

        CheckedTable::create('media_tags', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 60)->unique('uq_media_tags_name');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();
        });

        CheckedTable::create('media_tag_assignments', function (Blueprint $table): void {
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('media_tag_id');

            $table->primary(['media_id', 'media_tag_id']);
            $table->index('media_tag_id', 'ix_media_tag_assignments_tag');
            $table->foreign('media_id', 'fk_media_tag_assignments_media')->references('id')->on('media')->cascadeOnDelete();
            $table->foreign('media_tag_id', 'fk_media_tag_assignments_tag')->references('id')->on('media_tags')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_tag_assignments');
        Schema::dropIfExists('media_tags');
        Schema::table('media', function (Blueprint $table): void {
            $table->dropColumn('archived_at');
        });
    }
};
