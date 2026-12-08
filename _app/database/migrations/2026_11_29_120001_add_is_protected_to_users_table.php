<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marks the maintenance account of the developer (ADR 0298): it cannot be removed or locked out from the panel and other staff
 * do not manage it. Additive; every existing account stays unmarked.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CHECK = 'ck_users_is_protected_bool';

    public function up(): void
    {
        Schema::table('users', static fn (Blueprint $table) => $table->boolean('is_protected')->default(false));

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('users', [self::CHECK => 'is_protected IN (0, 1)']);

            return;
        }

        DB::statement('ALTER TABLE users ADD CONSTRAINT '.self::CHECK.' CHECK (is_protected IN (0, 1))');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('users', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE users DROP CHECK '.self::CHECK);
        }

        Schema::table('users', static fn (Blueprint $table) => $table->dropColumn('is_protected'));
    }
};
