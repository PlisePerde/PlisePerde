<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An account without a usable password deletes itself with an e-mail code (ADR 0150), so one-time codes get the purpose
 * `account_deletion`. The purpose CHECK widens: MySQL does it with DROP CHECK / ADD CONSTRAINT; SQLite cannot alter a CHECK, so the
 * table is rebuilt with its rows (codes are short-lived, nothing is lost).
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string PURPOSES = "purpose IN ('login', 'phone_verification', 'email_verification', 'password_reset', 'review_access', 'delivery_confirmation', 'account_deletion')";

    private const string OLD_PURPOSES = "purpose IN ('login', 'phone_verification', 'email_verification', 'password_reset', 'review_access', 'delivery_confirmation')";

    public function up(): void
    {
        $this->swap(self::PURPOSES, false);
    }

    public function down(): void
    {
        $this->swap(self::OLD_PURPOSES, true);
    }

    private function swap(string $purposeCheck, bool $dropNewPurpose): void
    {
        if ($dropNewPurpose) {
            DB::table('otp_codes')->where('purpose', 'account_deletion')->delete();
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE otp_codes DROP CHECK ck_otp_codes_purpose');
            DB::statement('ALTER TABLE otp_codes ADD CONSTRAINT ck_otp_codes_purpose CHECK ('.$purposeCheck.')');

            return;
        }

        Schema::disableForeignKeyConstraints();
        DB::statement('CREATE TABLE otp_codes_copy AS SELECT * FROM otp_codes');
        Schema::drop('otp_codes');

        CheckedTable::create('otp_codes', function (Blueprint $table): void {
            $table->id();
            $table->string('purpose', 32);
            $table->string('channel', 32);
            $table->string('recipient_key', 254)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('code_hash', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->unsignedTinyInteger('max_attempts');
            $table->string('active_key', 330)->collation('utf8mb4_0900_bin')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('consumed_at')->nullable();
            $table->dateTime('invalidated_at')->nullable();
            $table->char('requested_ip_hash', 64)->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique('active_key', 'uq_otp_codes_active_key');
            $table->index(['recipient_key', 'created_at'], 'ix_otp_codes_recipient_created');
            $table->foreign('user_id', 'fk_otp_codes_user')->references('id')->on('users')->cascadeOnDelete();
        }, [
            'ck_otp_codes_purpose' => $purposeCheck,
            'ck_otp_codes_channel' => "channel IN ('sms', 'email')",
            'ck_otp_codes_attempts' => 'attempt_count <= max_attempts',
        ]);

        $columns = implode(', ', array_intersect(Schema::getColumnListing('otp_codes'), Schema::getColumnListing('otp_codes_copy')));
        DB::statement("INSERT INTO otp_codes ({$columns}) SELECT {$columns} FROM otp_codes_copy");
        Schema::drop('otp_codes_copy');
        Schema::enableForeignKeyConstraints();
    }
};
