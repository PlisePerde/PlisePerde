<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The desi a shipment was priced with, in thousandths like shipping_quotes.chargeable_desi_milli (DBS-03-0077).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->unsignedBigInteger('desi_milli')->nullable()->after('volumetric_divisor');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', fn (Blueprint $table) => $table->dropColumn('desi_milli'));
    }
};
