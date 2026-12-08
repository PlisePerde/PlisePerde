<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Option values (SCT-04: value_key is ASCII and immutable). TRY amounts (DBC-12); percent in basis points (DBC-14).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('options', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('option_group_id');
            $table->string('value_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('price_adjustment_kind', 32)->default('none');
            $table->bigInteger('price_adjustment_minor')->default(0);
            $table->integer('price_adjustment_bp')->default(0);
            $table->string('light_transmission_key', 32)->nullable();
            $table->char('colour_hex', 7)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique(['option_group_id', 'value_key'], 'uq_options_group_value_key');
            $table->unique(['option_group_id', 'id'], 'uq_options_group_id');
            $table->foreign('option_group_id', 'fk_options_group')->references('id')->on('option_groups')->restrictOnDelete();
        }, [
            'ck_options_is_active' => 'is_active IN (0, 1)',
            'ck_options_adjustment_kind' => "price_adjustment_kind IN ('none', 'fixed', 'per_area', 'percent')",
            'ck_options_adjustment_percent' => "price_adjustment_kind <> 'percent' OR price_adjustment_minor = 0",
            'ck_options_adjustment_minor' => "price_adjustment_kind IN ('fixed', 'per_area') OR price_adjustment_minor = 0",
            'ck_options_adjustment_bp' => "price_adjustment_kind = 'percent' OR price_adjustment_bp = 0",
            'ck_options_light_transmission' => "light_transmission_key IS NULL OR light_transmission_key IN ('sheer', 'semi_blackout', 'blackout')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('options');
    }
};
