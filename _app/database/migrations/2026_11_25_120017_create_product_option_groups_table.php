<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option groups assigned to a product (SCT-05); the default value must belong to the same group.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('product_option_groups', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('option_group_id');
            $table->boolean('is_required')->default(true);
            $table->unsignedBigInteger('default_option_id')->nullable();
            $table->integer('sort_order')->default(0);

            $table->unique(['product_id', 'option_group_id'], 'uq_pog_product_group');
            $table->foreign('product_id', 'fk_pog_product')->references('id')->on('products')->cascadeOnDelete();
            $table->foreign('option_group_id', 'fk_pog_group')->references('id')->on('option_groups')->restrictOnDelete();
            $table->foreign(['option_group_id', 'default_option_id'], 'fk_pog_default_option')->references(['option_group_id', 'id'])->on('options')->restrictOnDelete();
        }, [
            'ck_product_option_groups_is_required' => 'is_required IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('product_option_groups');
    }
};
