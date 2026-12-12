<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Spec 092: one row per phone that has the store app and may get push notifications. The member is a link, not the owner:
 * a guest phone is registered before sign-in, a member has several phones, and signing out cuts the link.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('app_devices', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('platform', 10)->collation('utf8mb4_0900_bin');
            $table->string('environment', 12)->collation('utf8mb4_0900_bin');
            $table->char('token_hash', 64)->collation('utf8mb4_0900_bin');
            $table->text('token');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('app_version', 20)->nullable();
            $table->string('os_version', 20)->nullable();
            $table->string('permission', 12)->collation('utf8mb4_0900_bin')->default('unknown');
            $table->dateTime('last_seen_at');
            $table->dateTime('disabled_at')->nullable();
            $table->string('disabled_reason', 30)->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique('public_id', 'uq_app_devices_public');
            $table->unique('token_hash', 'uq_app_devices_token');
            $table->index(['user_id', 'disabled_at'], 'idx_app_devices_user_active');
            $table->foreign('user_id', 'fk_app_devices_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('locale', 'fk_app_devices_locale')->references('code')->on('locales')->cascadeOnUpdate()->restrictOnDelete();
        }, [
            'ck_app_devices_platform' => "platform IN ('ios', 'android')",
            'ck_app_devices_environment' => "environment IN ('production', 'sandbox')",
            'ck_app_devices_permission' => "permission IN ('granted', 'denied', 'unknown')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('app_devices');
    }
};
