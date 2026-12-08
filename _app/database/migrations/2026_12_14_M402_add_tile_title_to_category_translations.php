<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The title a category shows on its home page tile, per language, when it should differ from the category name (for example
 * "Düz - (Sade)"). Empty means the name is used. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_translations', static fn (Blueprint $table) => $table->string('tile_title', 120)->nullable());
    }

    public function down(): void
    {
        Schema::table('category_translations', static fn (Blueprint $table) => $table->dropColumn('tile_title'));
    }
};
