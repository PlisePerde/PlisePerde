<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Click counter of the short campaign links (URL-54, url-rules.md §12). Only rows with a short_link_target use it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slugs', function (Blueprint $table): void {
            $table->unsignedBigInteger('click_count')->default(0)->after('short_link_target');
            $table->dateTime('last_clicked_at')->nullable()->after('click_count');
        });
    }

    public function down(): void
    {
        Schema::table('slugs', function (Blueprint $table): void {
            $table->dropColumn(['click_count', 'last_clicked_at']);
        });
    }
};
