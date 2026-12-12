<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The moment the video of a product was added or last replaced (ADR-0797). Google asks for the upload date of a video; the product's
 * own last-saved time would move with every unrelated edit, so the date is kept apart and written only when the video changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dateTime('video_added_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('video_added_at');
        });
    }
};
