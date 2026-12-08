<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One-time codes (docs/04-database/schema/core.md, SCR-10, SCR-11): only the hash is stored, one active code per
 * purpose, channel and recipient through the unique active_key.
 */
return new class extends Migration
{
    public function up(): void
    {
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
            'ck_otp_codes_purpose' => "purpose IN ('login', 'phone_verification', 'email_verification', 'password_reset', 'review_access', 'delivery_confirmation')",
            'ck_otp_codes_channel' => "channel IN ('sms', 'email')",
            'ck_otp_codes_attempts' => 'attempt_count <= max_attempts',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_codes');
    }
};
