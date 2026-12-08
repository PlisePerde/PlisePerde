<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 920003 turns `user_legal_acceptances.user_id` into RESTRICT on MySQL because the acceptance is legal evidence (ADR 0080). Fresh SQLite
 * databases get RESTRICT from the create migration, but an older SQLite database still erases the proof with the user (CASCADE). This
 * rebuilds that table once with RESTRICT; rows are kept and a database that already has RESTRICT is left alone. SQLite only.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::setForeignKeyDeleteAction('user_legal_acceptances', 'user_id', 'cascade', 'restrict');
        }
    }

    public function down(): void
    {
        // Returning to CASCADE would let a user delete erase legal evidence again; the previous state is deliberately not restored.
    }
};
