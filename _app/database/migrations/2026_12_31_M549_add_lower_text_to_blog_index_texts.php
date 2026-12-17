<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The longer text below the blog list (ADR-0824): a guide in each language, edited on the Blog SEO screen like a category's lower
 * text. Optional and additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_index_texts', static fn (Blueprint $table) => $table->text('lower_text')->nullable()->after('cta_url'));
    }

    public function down(): void
    {
        Schema::table('blog_index_texts', static fn (Blueprint $table) => $table->dropColumn('lower_text'));
    }
};
