<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Bank transfers get their own admin page addressed by an upper-case ULID, never by the internal id (ADM-03, DBC-19). Additive:
 * the column stays nullable like the other late public ids; the next two migrations back-fill and make it unique.
 */
return new class extends Migration
{
    public function up(): void
    {
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_0900_bin';

        Schema::table('bank_transfer_payments', function (Blueprint $table) use ($binary): void {
            $table->char('public_id', 26)->collation($binary)->nullable()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('bank_transfer_payments', static fn (Blueprint $table) => $table->dropColumn('public_id'));
    }
};
