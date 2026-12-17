<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The picture groups of the gallery page (spec 095, owner's decision 16.12.2026): a group belongs to one page, has a place in the
 * page's order and can be hidden; its name lives per language in `gallery_group_translations`, its pictures in the media library
 * (collection `pictures`, readable folder `gallery/`).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('gallery_groups', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['page_id', 'sort_order'], 'ix_gallery_groups_page_sort');
            $table->foreign('page_id', 'fk_gallery_groups_page')->references('id')->on('pages')->cascadeOnDelete();
        });

        CheckedTable::create('gallery_group_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('gallery_group_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('name', 120);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['gallery_group_id', 'locale'], 'uq_gallery_group_translations_group_locale');
            $table->foreign('gallery_group_id', 'fk_gallery_group_translations_group')->references('id')->on('gallery_groups')->cascadeOnDelete();
            $table->foreign('locale', 'fk_gallery_group_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_group_translations');
        Schema::dropIfExists('gallery_groups');
    }
};
