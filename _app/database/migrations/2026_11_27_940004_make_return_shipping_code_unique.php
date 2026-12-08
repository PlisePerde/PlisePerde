<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            // A code is generated when the request moves to awaiting_shipment (returns-warranty.md §2); two requests never share one.
            $table->unique('return_shipping_code', 'uq_returns_shipping_code');
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->dropUnique('uq_returns_shipping_code');
        });
    }
};
