<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * P-04 (TK-1571): the size the inspector measured on a returned line. It is kept apart from `measured_*_mm`, which is what the
 * customer declared when asking for a wrong-size return (IAD-08). Both values are set together; the service enforces the pair.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('return_items', function (Blueprint $table): void {
            $table->unsignedInteger('inspected_width_mm')->nullable();
            $table->unsignedInteger('inspected_height_mm')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('return_items', function (Blueprint $table): void {
            $table->dropColumn(['inspected_width_mm', 'inspected_height_mm']);
        });
    }
};
