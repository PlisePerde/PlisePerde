<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * I-04: the carrier's report or the bank's reference a manual money movement was read from. One report covers many orders,
 * so the value is not unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_provider_effects', function (Blueprint $table): void {
            $table->string('external_reference', 100)->nullable()->after('provider_effect_key');
            $table->index('external_reference', 'ix_pay_eff_reference');
        });
    }

    public function down(): void
    {
        Schema::table('payment_provider_effects', function (Blueprint $table): void {
            $table->dropIndex('ix_pay_eff_reference');
            $table->dropColumn('external_reference');
        });
    }
};
