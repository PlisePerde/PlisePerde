<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Virtual media folders (docs/04-database/schema/content.md): cycles and root-level uniqueness are service checks.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('media_folders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 100);
            $table->integer('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['parent_id', 'name'], 'uq_media_folders_parent_name');
            $table->foreign('parent_id', 'fk_media_folders_parent')->references('id')->on('media_folders')->restrictOnDelete();
        }, ['ck_media_folders_parent' => 'parent_id IS NULL OR parent_id <> id']);
    }

    public function down(): void
    {
        Schema::dropIfExists('media_folders');
    }
};
