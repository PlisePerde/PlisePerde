<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * spatie/laravel-medialibrary table reviewed against the project rules (MIG-19): UTC datetimes, a required uuid
 * (every file lives in its own uuid folder, ICR-37) and the project columns locale, folder_id, alt_text_source, trashed_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('media', function (Blueprint $table): void {
            $table->id();
            $table->morphs('model');
            $table->char('uuid', 36)->collation('utf8mb4_0900_bin');
            $table->string('collection_name');
            $table->string('name');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->string('disk');
            $table->string('conversions_disk')->nullable();
            $table->unsignedBigInteger('size');
            $table->json('manipulations');
            $table->json('custom_properties');
            $table->json('generated_conversions');
            $table->json('responsive_images');
            $table->unsignedInteger('order_column')->nullable();
            $table->string('locale', 10)->collation('utf8mb4_0900_bin')->nullable();
            $table->unsignedBigInteger('folder_id')->nullable();
            $table->string('alt_text_source', 32)->nullable();
            $table->dateTime('trashed_at')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('uuid', 'uq_media_uuid');
            $table->index('order_column', 'ix_media_order');
            $table->index(['folder_id', 'trashed_at'], 'ix_media_folder_trashed');
            $table->foreign('locale', 'fk_media_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('folder_id', 'fk_media_folder')->references('id')->on('media_folders')->restrictOnDelete();
        }, [
            'ck_media_alt_text_source' => "alt_text_source IS NULL OR alt_text_source IN ('manual', 'ai', 'filename')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
