<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Members' favourite products (docs/04-database/schema/customers.md `favorites`, MUS-19). A guest keeps favourites in the
 * browser; they join this table when the guest signs in. Deleted with the user, never with the product (RESTRICT).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('favorites', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->dateTime('created_at');

            $table->unique(['user_id', 'product_id'], 'uq_favorites_user_product');
            $table->foreign('user_id', 'fk_favorites_user')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_favorites_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('variant_id', 'fk_favorites_variant')->references('id')->on('product_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorites');
    }
};
