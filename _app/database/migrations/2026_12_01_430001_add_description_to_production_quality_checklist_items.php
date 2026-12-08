<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How an inspector checks a quality point (AU-04): a short explanation shown under the item in the production checklist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quality_checklist_items', function (Blueprint $table): void {
            $table->string('description', 500)->nullable()->after('label');
        });
    }

    public function down(): void
    {
        Schema::table('quality_checklist_items', function (Blueprint $table): void {
            $table->dropColumn('description');
        });
    }
};
