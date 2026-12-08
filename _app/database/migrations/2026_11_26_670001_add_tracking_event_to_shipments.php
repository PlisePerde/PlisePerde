<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The last carrier event a shipment applied (KRG-32): a repeated event (same key) or an older one (earlier time) is ignored,
 * so a webhook retry or a late notification never repeats or reverses a status change. A full per-event log needs its own
 * table, which the database contract does not have yet (integrations.md §5, Q-24).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('tracking_event_key', 128)->nullable()->after('tracking_number');
            $table->dateTime('tracking_event_at')->nullable()->after('tracking_event_key');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn(['tracking_event_key', 'tracking_event_at']);
        });
    }
};
