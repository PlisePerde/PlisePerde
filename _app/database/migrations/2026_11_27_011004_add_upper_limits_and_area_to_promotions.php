<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Upper limits and the area requirement (mm²) of a promotion (docs/04-database/schema/marketing.md section 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->bigInteger('max_subtotal_minor')->nullable();
            $table->unsignedInteger('max_quantity')->nullable();
            $table->bigInteger('min_area_mm2')->nullable();
            $table->bigInteger('max_area_mm2')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropColumn(['max_subtotal_minor', 'max_quantity', 'min_area_mm2', 'max_area_mm2']);
        });
    }
};
