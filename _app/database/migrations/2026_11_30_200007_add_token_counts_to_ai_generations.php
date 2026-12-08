<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What a text cost, as the provider counted it (BM-03). Empty when the provider does not say. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_generations', static function (Blueprint $table): void {
            $table->unsignedInteger('input_tokens')->nullable();
            $table->unsignedInteger('output_tokens')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ai_generations', static fn (Blueprint $table) => $table->dropColumn(['input_tokens', 'output_tokens']));
    }
};
