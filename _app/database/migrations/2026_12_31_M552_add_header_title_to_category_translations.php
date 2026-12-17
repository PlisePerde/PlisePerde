<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The shorter name a category shows in the desktop header's main menu, per language, when its own name is too long for the row (for
 * example "Yedek Parça" for "Plise Perde Yedek Parça"). Empty means the name is used; the mobile menu and every other place keep the
 * name. Additive (ADR-0828).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_translations', static fn (Blueprint $table) => $table->string('header_title', 60)->nullable());
    }

    public function down(): void
    {
        Schema::table('category_translations', static fn (Blueprint $table) => $table->dropColumn('header_title'));
    }
};
