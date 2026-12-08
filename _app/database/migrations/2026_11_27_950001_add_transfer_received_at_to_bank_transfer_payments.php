<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ODM-34: a customer's "I paid" without a receipt holds the reservation only for `payments.declaration_grace_hours`, so the
 * moment the transfer was reported needs its own column (`updated_at` also moves with every operator action).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('bank_transfer_payments', 'transfer_received_at')) {
            return;
        }

        Schema::table('bank_transfer_payments', function (Blueprint $table): void {
            $table->dateTime('transfer_received_at')->nullable()->after('expires_at');
        });

        DB::table('bank_transfer_payments')->where('status', 'transfer_received')->update(['transfer_received_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('bank_transfer_payments', function (Blueprint $table): void {
            $table->dropColumn('transfer_received_at');
        });
    }
};
