<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Q-119 (proposal applied): a library file that belongs to no record is owned by a media_library_items row, because the media package
 * needs an owner model. media_usages records where a library file is referenced from other records (ICR-46); a file attached directly
 * to a product, banner or option counts through its owner and needs no row here.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('media_library_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('created_by_user_id', 'fk_media_library_items_user')->references('id')->on('users')->nullOnDelete();
        });

        CheckedTable::create('media_usages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('media_id');
            $table->string('usable_type', 100);
            $table->unsignedBigInteger('usable_id');
            $table->string('field', 64);
            $table->dateTime('created_at')->nullable();

            $table->unique(['media_id', 'usable_type', 'usable_id', 'field'], 'uq_media_usages_reference');
            $table->index(['usable_type', 'usable_id'], 'ix_media_usages_usable');
            $table->foreign('media_id', 'fk_media_usages_media')->references('id')->on('media')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_usages');
        Schema::dropIfExists('media_library_items');
    }
};
