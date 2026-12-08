<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A refused cash-on-delivery parcel travels back to the shop; stock rises only when someone confirms it physically arrived (ODM-47).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_on_delivery_refusals', function (Blueprint $table): void {
            $table->dateTime('stock_returned_at')->nullable();
            $table->unsignedBigInteger('stock_returned_by_user_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cash_on_delivery_refusals', fn (Blueprint $table) => $table->dropColumn(['stock_returned_at', 'stock_returned_by_user_id']));
    }
};
