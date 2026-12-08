<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tax classes (docs/04-database/schema/core.md); rates live in zone_tax_rules, never here.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('tax_classes', function (Blueprint $table): void {
            $table->id();
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('code_key', 'uq_tax_classes_code_key');
        }, [
            'ck_tax_classes_is_active' => 'is_active IN (0, 1)',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_classes');
    }
};
