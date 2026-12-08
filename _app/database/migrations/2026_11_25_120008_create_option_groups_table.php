<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Global option groups: fabric, mechanism, remote, mounting, profile colour (catalog.md §4).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('option_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('selection_mode', 32)->default('single');
            $table->string('display_mode', 32)->default('list');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code_key', 'uq_option_groups_code_key');
        }, [
            'ck_option_groups_is_active' => 'is_active IN (0, 1)',
            'ck_option_groups_selection_mode' => "selection_mode IN ('single', 'multiple')",
            'ck_option_groups_display_mode' => "display_mode IN ('list', 'swatch', 'card')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('option_groups');
    }
};
