<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The one video of a product (ADR-0797): a link to a YouTube video, or a file of the shop's own on the public disk. The page shows it
 * as the last slide of the gallery; when both are set the file wins. Language independent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('video_url', 255)->nullable();
            $table->string('video_file', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['video_url', 'video_file']);
        });
    }
};
