<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The longer text of a category that stands below the product list (K-06). Optional and additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('category_translations', static fn (Blueprint $table) => $table->text('lower_text')->nullable());
    }

    public function down(): void
    {
        Schema::table('category_translations', static fn (Blueprint $table) => $table->dropColumn('lower_text'));
    }
};
