<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The part of an exchange credit the replacement did not use, tax included (IAD-57). It is kept on the return so staff can pay
 * it back from the panel when the card refund could not run at exchange time; what was already refunded is read from `refunds`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->unsignedBigInteger('exchange_excess_minor')->default(0)->after('exchange_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('returns', function (Blueprint $table): void {
            $table->dropColumn('exchange_excess_minor');
        });
    }
};
