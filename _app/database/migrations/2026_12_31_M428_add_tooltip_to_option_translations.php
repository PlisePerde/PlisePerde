<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A short hint per option value and language, shown as a tooltip over the option card in the wizard (for example what a mounting type
 * costs extra and where it fits).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('option_translations', function (Blueprint $table): void {
            $table->string('tooltip', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('option_translations', function (Blueprint $table): void {
            $table->dropColumn('tooltip');
        });
    }
};
