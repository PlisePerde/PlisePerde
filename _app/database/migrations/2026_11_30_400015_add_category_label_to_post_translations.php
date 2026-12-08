<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The topic a blog post belongs to, written per language; the blog index filters by it (K-11). Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('post_translations', static fn (Blueprint $table) => $table->string('category_label', 80)->nullable());
    }

    public function down(): void
    {
        Schema::table('post_translations', static fn (Blueprint $table) => $table->dropColumn('category_label'));
    }
};
