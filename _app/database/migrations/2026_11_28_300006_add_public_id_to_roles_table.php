<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Role screens are addressed by an upper-case ULID, never by the internal id (AGENTS.md rule 4, DBC-19, DBC-20). Existing roles
 * keep their rows and links and receive a ULID; the column is added nullable, back-filled, then made NOT NULL + UNIQUE. SQLite is
 * rebuilt through the CHECK- and row-preserving rebuilder: `->change()` would drop the table and cascade to the permission links.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        $sqlite = DB::getDriverName() === 'sqlite';
        $binary = $sqlite ? 'BINARY' : 'utf8mb4_0900_bin';

        Schema::table('roles', static function (Blueprint $table) use ($binary): void {
            $table->char('public_id', 26)->collation($binary)->nullable()->after('id');
        });

        DB::table('roles')->whereNull('public_id')->orderBy('id')->chunkById(500, static function ($rows): void {
            foreach ($rows as $row) {
                DB::table('roles')->where('id', $row->id)->update(['public_id' => Str::upper((string) Str::ulid())]);
            }
        });

        if ($sqlite) {
            SqliteCheckRebuilder::requireColumns('roles', ['public_id']);
        } else {
            Schema::table('roles', static function (Blueprint $table): void {
                $table->char('public_id', 26)->collation('utf8mb4_0900_bin')->nullable(false)->change();
            });
        }

        Schema::table('roles', static function (Blueprint $table): void {
            $table->unique('public_id', 'uq_roles_public_id');
        });
    }

    public function down(): void
    {
        Schema::table('roles', static function (Blueprint $table): void {
            $table->dropUnique('uq_roles_public_id');
        });

        Schema::table('roles', static function (Blueprint $table): void {
            $table->dropColumn('public_id');
        });
    }
};
