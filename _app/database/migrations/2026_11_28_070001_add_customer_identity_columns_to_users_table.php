<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The member's country (MUS-06, MUS-35) and the new e-mail address or phone number that waits for its proof (MUS-41, MUS-72): the old
 * one stays in use until the new one is proved (docs/04-database/schema/core.md). SQLite gets no foreign key here, because adding one
 * would rebuild the users table and lose its CHECK constraints; there the form only offers countries of the reference table.
 */
return new class extends Migration
{
    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        Schema::table('users', function (Blueprint $table) use ($sqlite): void {
            $table->char('country_code', 2)->collation($sqlite ? 'BINARY' : 'utf8mb4_0900_bin')->nullable()->after('phone_verified_at');
            $table->string('pending_email', 254)->nullable()->after('email_key');
            $table->string('pending_phone', 16)->collation($sqlite ? 'BINARY' : 'utf8mb4_0900_bin')->nullable()->after('phone_verified_at');

            if (! $sqlite) {
                $table->foreign('country_code', 'fk_users_country')->references('code')->on('countries')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';

        Schema::table('users', function (Blueprint $table) use ($sqlite): void {
            if (! $sqlite) {
                $table->dropForeign('fk_users_country');
            }

            $table->dropColumn(['country_code', 'pending_email', 'pending_phone']);
        });
    }
};
