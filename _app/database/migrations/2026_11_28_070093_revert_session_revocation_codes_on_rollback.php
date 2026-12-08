<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rollback data step of the session revocation OTP purpose (MIG-03): it runs before the CHECK is narrowed. The rows are kept:
 * a code of the removed purpose is invalidated and can no longer be used for anything.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Nothing to do: this step only undoes data on rollback.
    }

    public function down(): void
    {
        DB::table('otp_codes')->where('purpose', 'session_revocation')->update(['purpose' => 'login', 'active_key' => null, 'invalidated_at' => now()]);
    }
};
