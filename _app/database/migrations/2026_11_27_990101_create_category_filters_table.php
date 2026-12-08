<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-category filter setup (LST-19): which filter groups a category shows, in which order and whether each starts open.
 * A category without rows uses the default set from config/listing.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('category_filters', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('filter_key', 32);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_open_by_default')->default(true);

            $table->unique(['category_id', 'filter_key'], 'uq_category_filters_category_key');
            $table->index(['category_id', 'sort_order'], 'ix_category_filters_order');
            $table->foreign('category_id', 'fk_category_filters_category')->references('id')->on('categories')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_filters');
    }
};
