<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Circular FK between products and price_matrices, added after both exist (MIG-04). SQLite cannot add a FK
 * to an existing table; there the relation is enforced by the service layer and the matrix check test.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->foreign('default_price_matrix_id', 'fk_products_default_matrix')->references('id')->on('price_matrices')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropForeign('fk_products_default_matrix');
        });
    }
};
