<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The two how-to videos of a product (ADR-0798): how to measure and how to install it, each a YouTube link shown beside the size
 * drawing in the product wizard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('measure_video_url', 255)->nullable();
            $table->string('install_video_url', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['measure_video_url', 'install_video_url']);
        });
    }
};
