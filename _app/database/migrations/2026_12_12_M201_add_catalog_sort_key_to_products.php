<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The place of a product in every default list, derived from its stock codes (spec 067, ADR-0746).
 */
return new class extends Migration
{
    public function up(): void
    {
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_0900_bin';

        Schema::table('products', function (Blueprint $table) use ($binary): void {
            $table->string('catalog_sort_key', 191)->collation($binary)->nullable();
            $table->index(['status', 'catalog_sort_key'], 'ix_products_catalog_sort');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('ix_products_catalog_sort');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('catalog_sort_key');
        });
    }
};
