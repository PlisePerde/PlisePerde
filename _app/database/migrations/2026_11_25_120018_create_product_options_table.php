<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option values a product may use; composite FKs keep the value inside an assigned group (SCT-06).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_options', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('option_group_id');
            $table->unsignedBigInteger('option_id');
            $table->bigInteger('price_adjustment_override_minor')->nullable();
            $table->unsignedBigInteger('price_matrix_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);

            $table->unique(['product_id', 'option_id'], 'uq_product_options_product_option');
            $table->foreign('product_id', 'fk_product_options_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign(['product_id', 'option_group_id'], 'fk_product_options_pog')->references(['product_id', 'option_group_id'])->on('product_option_groups')->cascadeOnDelete();
            $table->foreign(['option_group_id', 'option_id'], 'fk_product_options_option')->references(['option_group_id', 'id'])->on('options')->restrictOnDelete();
            $table->foreign('price_matrix_id', 'fk_product_options_matrix')->references('id')->on('price_matrices')->restrictOnDelete();
        }, [
            'ck_product_options_is_active' => 'is_active IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_options');
    }
};
