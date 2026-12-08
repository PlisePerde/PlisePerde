<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The tracking history of a parcel (Q-03, ADR-0620): one row per carrier event, per status a poll or staff applied. `shipments`
 * still keeps the last event key and time that make a repeated or older carrier event a no-op (KRG-32); this table only reads
 * back. A carrier event key is unique per shipment, so a webhook retry never writes a second row; an event that did not come from a carrier gets a key of its own. Additive.
 * docs/04-database/schema/cart-orders.md (shipment_events).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('shipment_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('shipment_id');
            $table->string('event_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('status_key', 32)->nullable();
            $table->string('source', 16);
            $table->dateTime('occurred_at');
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique(['shipment_id', 'event_key'], 'uq_shipment_events_key');
            $table->index(['shipment_id', 'occurred_at', 'id'], 'ix_shipment_events_shipment');
            $table->foreign('shipment_id', 'fk_shipment_events_shipment')->references('id')->on('shipments')->restrictOnDelete();
            $table->foreign('actor_user_id', 'fk_shipment_events_actor')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_shipment_events_source' => "source IN ('carrier_webhook','carrier_poll','staff','system')",
            'ck_shipment_events_status' => "status_key IS NULL OR status_key IN ('created','handed_over','in_transit','out_for_delivery','delivered','delivery_failed','returned_to_sender','cancelled')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_events');
    }
};
