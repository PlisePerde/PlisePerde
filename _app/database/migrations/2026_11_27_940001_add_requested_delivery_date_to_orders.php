<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            // The customer's own, later delivery day (URT-31); only stored while production.align_to_requested_date is on.
            $table->date('requested_delivery_date')->nullable()->after('promised_delivery_date');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('requested_delivery_date');
        });
    }
};
