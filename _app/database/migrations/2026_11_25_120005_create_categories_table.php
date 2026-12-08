<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Category tree (docs/04-database/schema/catalog.md); cycles are checked in the service (KAT-09).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->integer('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_categories_public_id');
            $table->index(['parent_id', 'sort_order'], 'ix_categories_parent_sort');
            $table->foreign('parent_id', 'fk_categories_parent')->references('id')->on('categories')->restrictOnDelete();
        }, [
            'ck_categories_status' => "status IN ('draft', 'published', 'archived')",
            'ck_categories_parent' => 'parent_id IS NULL OR parent_id <> id',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
