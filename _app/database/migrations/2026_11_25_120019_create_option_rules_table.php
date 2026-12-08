<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option rules as data, never code (SCT-07).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('option_rules', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('rule_kind', 32);
            $table->unsignedBigInteger('if_option_id');
            $table->unsignedBigInteger('then_option_group_id')->nullable();
            $table->unsignedBigInteger('then_option_id')->nullable();
            $table->string('dimension_axis', 32)->nullable();
            $table->unsignedBigInteger('dimension_value_mm')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->index(['product_id', 'is_active'], 'ix_option_rules_product');
            $table->foreign('product_id', 'fk_option_rules_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('if_option_id', 'fk_option_rules_if_option')->references('id')->on('options')->restrictOnDelete();
            $table->foreign('then_option_group_id', 'fk_option_rules_then_group')->references('id')->on('option_groups')->restrictOnDelete();
            $table->foreign('then_option_id', 'fk_option_rules_then_option')->references('id')->on('options')->restrictOnDelete();
        }, [
            'ck_option_rules_is_active' => 'is_active IN (0, 1)',
            'ck_option_rules_kind' => "rule_kind IN ('requires', 'excludes', 'dimension_min', 'dimension_max', 'visible_when')",
            'ck_option_rules_axis' => "dimension_axis IS NULL OR dimension_axis IN ('width', 'height', 'area')",
            'ck_option_rules_shape' => "(rule_kind IN ('requires', 'excludes') AND then_option_group_id IS NOT NULL AND then_option_id IS NOT NULL AND dimension_axis IS NULL) OR (rule_kind = 'visible_when' AND then_option_group_id IS NOT NULL AND then_option_id IS NULL AND dimension_axis IS NULL) OR (rule_kind IN ('dimension_min', 'dimension_max') AND dimension_axis IS NOT NULL AND dimension_value_mm > 0)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('option_rules');
    }
};
