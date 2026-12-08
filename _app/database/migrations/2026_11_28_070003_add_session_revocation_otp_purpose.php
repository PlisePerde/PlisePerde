<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Log out my other devices" can be confirmed with an e-mail code when the member has no password of their own (MUS-67), so one-time
 * codes get the purpose `session_revocation`. Same CHECK change as `account_deletion` (ADR 0150).
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string PURPOSES = "purpose IN ('login', 'phone_verification', 'email_verification', 'password_reset', 'review_access', 'delivery_confirmation', 'account_deletion', 'session_revocation')";

    private const string OLD_PURPOSES = "purpose IN ('login', 'phone_verification', 'email_verification', 'password_reset', 'review_access', 'delivery_confirmation', 'account_deletion')";

    public function up(): void
    {
        $this->swap(self::PURPOSES);
    }

    public function down(): void
    {
        $this->swap(self::OLD_PURPOSES);
    }

    private function swap(string $check): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE otp_codes DROP CHECK ck_otp_codes_purpose');
            DB::statement('ALTER TABLE otp_codes ADD CONSTRAINT ck_otp_codes_purpose CHECK ('.$check.')');

            return;
        }

        SqliteCheckRebuilder::drop('otp_codes', ['ck_otp_codes_purpose']);
        SqliteCheckRebuilder::add('otp_codes', ['ck_otp_codes_purpose' => $check]);
    }
};
