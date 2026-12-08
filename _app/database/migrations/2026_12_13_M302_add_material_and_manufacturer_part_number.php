<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a product is made of, per language, and the manufacturer's own part number of a variant (ADR-0753). Both stay empty
 * until somebody who knows writes them. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_translations', static fn (Blueprint $table) => $table->string('material', 200)->nullable());
        Schema::table('product_variants', static fn (Blueprint $table) => $table->string('mpn', 70)->nullable());
    }

    public function down(): void
    {
        Schema::table('product_translations', static fn (Blueprint $table) => $table->dropColumn('material'));
        Schema::table('product_variants', static fn (Blueprint $table) => $table->dropColumn('mpn'));
    }
};
