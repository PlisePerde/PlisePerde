<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P-04: what the inspector saw on one returned line: a note and one photo kept in the return's private folder.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_items', function (Blueprint $table): void {
            $table->string('inspection_note', 500)->nullable();
            $table->string('inspection_photo_path', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('return_items', function (Blueprint $table): void {
            $table->dropColumn(['inspection_note', 'inspection_photo_path']);
        });
    }
};
