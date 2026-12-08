<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the reviewer allowed their photos in the shop's gallery; empty means they did not (A-07). Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', static fn (Blueprint $table) => $table->dateTime('gallery_consent_at')->nullable());
    }

    public function down(): void
    {
        Schema::table('reviews', static fn (Blueprint $table) => $table->dropColumn('gallery_consent_at'));
    }
};
