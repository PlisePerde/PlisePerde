<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Warranty periods per component; exact durations are open (Q-105).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('warranty_policies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('option_id')->nullable();
            $table->string('component_key', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedSmallInteger('warranty_months');
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->foreign('product_id', 'fk_warranty_policies_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('option_id', 'fk_warranty_policies_option')->references('id')->on('options')->restrictOnDelete();
        }, [
            'ck_warranty_policies_is_active' => 'is_active IN (0, 1)',
            'ck_warranty_policies_target' => 'product_id IS NOT NULL OR option_id IS NOT NULL',
            'ck_warranty_policies_months' => 'warranty_months > 0',
            'ck_warranty_policies_component' => "component_key IN ('motor', 'mechanism', 'fabric', 'profile')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_policies');
    }
};
