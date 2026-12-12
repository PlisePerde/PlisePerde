<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The day each how-to video of a product was added or replaced (ADR-0798): the structured data of a video needs its upload date, and
 * the product's own last-saved time would move with every unrelated edit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dateTime('measure_video_added_at')->nullable();
            $table->dateTime('install_video_added_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['measure_video_added_at', 'install_video_added_at']);
        });
    }
};
