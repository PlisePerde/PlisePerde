<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            // The shipping label print queue (T-3.3.04, ADR 0133): a created shipment waits here until its label has been printed.
            $table->dateTime('label_printed_at')->nullable()->after('delivered_at');
            $table->index(['status', 'label_printed_at'], 'ix_shipments_label_queue');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropIndex('ix_shipments_label_queue');
            $table->dropColumn('label_printed_at');
        });
    }
};
