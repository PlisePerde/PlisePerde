<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The measurement list of a corporate project request, read from the uploaded spreadsheet (B2B-42): one row per window.
 * Sizes are millimetres, the unit of every size in the shop.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('project_request_measurements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('project_request_id');
            $table->unsignedInteger('line_no');
            $table->unsignedInteger('width_mm');
            $table->unsignedInteger('height_mm');
            $table->unsignedInteger('quantity');
            $table->string('note', 200)->nullable();
            $table->datetimes();

            $table->unique(['project_request_id', 'line_no'], 'uq_project_request_measurements_line');
            $table->foreign('project_request_id', 'fk_project_request_measurements_request')->references('id')->on('project_requests')->cascadeOnDelete();
        }, [
            'ck_project_request_measurements_size' => 'width_mm > 0 AND height_mm > 0',
            'ck_project_request_measurements_quantity' => 'quantity > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('project_request_measurements');
    }
};
