<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Matrix cells keyed by upper bounds; a size rounds up to the smallest covering cell (SCT-08). TRY amounts.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('price_matrix_cells', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('price_matrix_id');
            $table->unsignedInteger('width_max_mm');
            $table->unsignedInteger('height_max_mm');
            $table->bigInteger('amount_minor');

            $table->unique(['price_matrix_id', 'width_max_mm', 'height_max_mm'], 'uq_pmc_matrix_w_h');
            $table->foreign('price_matrix_id', 'fk_pmc_matrix')->references('id')->on('price_matrices')->cascadeOnDelete();
        }, [
            'ck_price_matrix_cells_values' => 'width_max_mm > 0 AND height_max_mm > 0 AND amount_minor >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('price_matrix_cells');
    }
};
