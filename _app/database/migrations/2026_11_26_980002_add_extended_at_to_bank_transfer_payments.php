<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marks the one allowed deadline extension of a bank transfer (STK-24, Q-58).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transfer_payments', function (Blueprint $table): void {
            $table->dateTime('extended_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bank_transfer_payments', fn (Blueprint $table) => $table->dropColumn('extended_at'));
    }
};
