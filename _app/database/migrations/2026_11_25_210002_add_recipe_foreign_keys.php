<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign keys that waited for the materials and recipe tables: variant stock material and the recipe version copied on order lines.
 */
return new class extends Migration
{
    public function up(): void
    {
        // On SQLite, adding a foreign key rebuilds the table and drops its CHECK constraints (MIG-08), so these two links
        // are added on MySQL only; the stock and recipe services enforce them on every engine.
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->foreign('material_id', 'fk_product_variants_material')->references('id')->on('materials')->restrictOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->foreign('bill_of_materials_id', 'fk_order_items_bom')->references('id')->on('bill_of_materials')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropForeign('fk_order_items_bom');
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropForeign('fk_product_variants_material');
        });
    }
};
