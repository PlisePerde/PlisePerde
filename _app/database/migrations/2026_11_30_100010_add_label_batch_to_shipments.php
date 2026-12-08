<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F-07: which bulk file a shipment's label was printed into, so a print that never reached the printer can be put back
 * into the queue as a whole.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->string('label_batch_name', 120)->nullable()->after('label_printed_at');
            $table->index('label_batch_name', 'ix_shipments_label_batch');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropIndex('ix_shipments_label_batch');
            $table->dropColumn('label_batch_name');
        });
    }
};
