<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customer identity columns on the shared users table (docs/04-database/schema/core.md, Q-69): public id, canonical
 * e-mail key, E.164 phone, dealer number, status. Existing rows are filled by the next migration. SQLite cannot add
 * CHECK constraints to an existing table (MIG-09), so the status and key formats are guarded in the model and tests.
 */
return new class extends Migration
{
    public function up(): void
    {
        // SQLite has no utf8mb4_0900_bin; its default comparison is already binary (MIG-07).
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_0900_bin';

        Schema::table('users', function (Blueprint $table) use ($binary): void {
            $table->char('public_id', 26)->collation($binary)->nullable()->after('id');
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('last_name', 100)->nullable()->after('first_name');
            $table->string('email_key', 254)->collation($binary)->nullable()->after('email');
            $table->string('phone', 16)->collation($binary)->nullable()->after('email_verified_at');
            $table->dateTime('phone_verified_at')->nullable()->after('phone');
            $table->string('preferred_locale', 10)->nullable()->after('password');
            $table->unsignedInteger('dealer_number')->nullable()->after('preferred_locale');
            $table->string('status', 32)->default('active')->after('dealer_number');
            $table->dateTime('anonymized_at')->nullable()->after('status');

            $table->unique('public_id', 'uq_users_public_id');
            $table->unique('email_key', 'uq_users_email_key');
            $table->unique('phone', 'uq_users_phone');
            $table->unique('dealer_number', 'uq_users_dealer_number');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('uq_users_public_id');
            $table->dropUnique('uq_users_email_key');
            $table->dropUnique('uq_users_phone');
            $table->dropUnique('uq_users_dealer_number');
            $table->dropColumn(['public_id', 'first_name', 'last_name', 'email_key', 'phone', 'phone_verified_at', 'preferred_locale', 'dealer_number', 'status', 'anonymized_at']);
        });
    }
};
