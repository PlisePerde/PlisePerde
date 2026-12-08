<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The shipping label print queue is gone with the bulk document centre (CK-013): a label is downloaded one parcel at a time,
 * so the "label printed" mark, the bulk file name it was printed with and their indexes are dropped for good.
 *
 * Contract step: 2026_11_30_100010_add_label_batch_to_shipments.php
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropIndex('ix_shipments_label_queue');
            $table->dropIndex('ix_shipments_label_batch');
        });

        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropColumn(['label_printed_at', 'label_batch_name']);
        });
    }

    /** The original migrations bring the empty columns and indexes back so the chain rolls back on a development database. */
    public function down(): void
    {
        foreach (['2026_11_27_940003_add_label_printed_at_to_shipments', '2026_11_30_100010_add_label_batch_to_shipments'] as $file) {
            (require database_path('migrations/'.$file.'.php'))->up();
        }
    }
};
