<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `public_id` is how admin and customer addresses name a record (DBC-19, DBC-29): a row without one cannot be opened, so the
 * column is required. SQLite is rebuilt through the CHECK-preserving rebuilder instead of `->change()`.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array TABLES = ['users', 'activity_log', 'bill_of_materials', 'warranty_policies', 'redirects'];

    public function up(): void
    {
        $this->set(false);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // Allowing empty values again needs no rebuild for development: the required column accepts every row the old one did.
            return;
        }

        $this->set(true);
    }

    private function set(bool $nullable): void
    {
        foreach (self::TABLES as $table) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::requireColumns($table, ['public_id']);

                continue;
            }

            Schema::table($table, static function (Blueprint $blueprint) use ($nullable): void {
                $blueprint->char('public_id', 26)->collation('utf8mb4_0900_bin')->nullable($nullable)->change();
            });
        }
    }
};
