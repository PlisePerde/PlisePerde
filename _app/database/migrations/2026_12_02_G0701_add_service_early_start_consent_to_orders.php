<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The buyer's express request that a paid service (measurement, installation) starts before the withdrawal period ends (LEG-03-0095).
 * Without this proof a withdrawal refunds the whole service; with it the part already performed is paid for (LEG-03-0154). The text is
 * the wording the buyer saw, kept as evidence like the late delivery consent. Additive: existing orders stay without a consent.
 * docs/04-database/schema/cart-orders.md, ADR-0367.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dateTime('service_early_start_accepted_at')->nullable();
            $table->text('service_early_start_consent_text')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', static fn (Blueprint $table) => $table->dropColumn(['service_early_start_accepted_at', 'service_early_start_consent_text']));
    }
};
