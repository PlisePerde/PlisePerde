<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recipes (BOM) and the option-to-material mapping (docs/04-database/schema/inventory-production.md §4, SIP-09…SIP-12).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('bill_of_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('version');
            $table->string('status', 32)->default('draft');
            $table->string('active_key', 40)->collation('utf8mb4_0900_bin')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('activated_at')->nullable();
            $table->dateTime('superseded_at')->nullable();
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['product_id', 'version'], 'uq_bom_product_version');
            $table->unique('active_key', 'uq_bom_active');
            $table->foreign('product_id', 'fk_bom_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_bom_created_by')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bom_status' => "status IN ('draft','active','superseded')",
            'ck_bom_active_key' => "(status = 'active') = (active_key IS NOT NULL)",
        ]);

        CheckedTable::create('bom_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('bill_of_materials_id');
            $table->unsignedSmallInteger('line_no');
            $table->string('kind', 32);
            $table->string('material_source', 32)->nullable();
            $table->unsignedBigInteger('material_id')->nullable();
            $table->unsignedBigInteger('option_group_id')->nullable();
            $table->string('material_role', 32)->nullable();
            $table->string('output_key', 64)->nullable();
            $table->string('quantity_formula', 500);
            $table->unsignedInteger('waste_bp')->default(0);
            $table->string('round_mode', 32)->default('up');
            $table->string('cut_label', 100)->nullable();

            $table->unique(['bill_of_materials_id', 'line_no'], 'uq_bom_lines_line');
            $table->foreign('bill_of_materials_id', 'fk_bom_lines_bom')->references('id')->on('bill_of_materials')->cascadeOnDelete();
            $table->foreign('material_id', 'fk_bom_lines_material')->references('id')->on('materials')->restrictOnDelete();
            $table->foreign('option_group_id', 'fk_bom_lines_group')->references('id')->on('option_groups')->restrictOnDelete();
        }, [
            'ck_bom_lines_kind' => "kind IN ('material','output')",
            'ck_bom_lines_source' => "(kind = 'material') = (material_source IS NOT NULL)",
            'ck_bom_lines_fixed' => "(material_source = 'fixed') = (material_id IS NOT NULL)",
            'ck_bom_lines_selected' => "(material_source = 'selected_option') = (option_group_id IS NOT NULL AND material_role IS NOT NULL)",
            'ck_bom_lines_output' => "(kind = 'output') = (output_key IS NOT NULL)",
            'ck_bom_lines_waste_kind' => "kind = 'material' OR waste_bp = 0",
            'ck_bom_lines_round' => "kind = 'output' OR round_mode = 'up'",
            'ck_bom_lines_waste' => 'waste_bp BETWEEN 0 AND 10000',
        ]);

        CheckedTable::create('bom_line_conditions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('bom_line_id');
            $table->unsignedBigInteger('option_group_id');
            $table->unsignedBigInteger('option_id');

            $table->unique(['bom_line_id', 'option_id'], 'uq_bom_cond_line_option');
            $table->foreign('bom_line_id', 'fk_bom_cond_line')->references('id')->on('bom_lines')->cascadeOnDelete();
            $table->foreign(['option_group_id', 'option_id'], 'fk_bom_cond_option')->references(['option_group_id', 'id'])->on('options')->restrictOnDelete();
        });

        CheckedTable::create('option_material_mappings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('option_id');
            $table->string('material_role', 32);
            $table->unsignedBigInteger('material_id');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['option_id', 'material_role'], 'uq_opt_mat_option_role');
            $table->foreign('option_id', 'fk_opt_mat_option')->references('id')->on('options')->restrictOnDelete();
            $table->foreign('material_id', 'fk_opt_mat_material')->references('id')->on('materials')->restrictOnDelete();
        }, [
            'ck_opt_mat_role' => "material_role IN ('fabric','top_profile','bottom_profile')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('option_material_mappings');
        Schema::dropIfExists('bom_line_conditions');
        Schema::dropIfExists('bom_lines');
        Schema::dropIfExists('bill_of_materials');
    }
};
