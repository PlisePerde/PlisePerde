<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Audit entries are addressed by an upper-case ULID, never by the internal id (ADM-03, DBC-19). Existing rows are filled
 * here; new rows get theirs from the model.
 */
return new class extends Migration
{
    public function up(): void
    {
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_0900_bin';

        Schema::table('activity_log', function (Blueprint $table) use ($binary): void {
            $table->char('public_id', 26)->collation($binary)->nullable()->after('id');
        });

        DB::table('activity_log')->whereNull('public_id')->orderBy('id')->each(static function (object $row): void {
            DB::table('activity_log')->where('id', $row->id)->update(['public_id' => Str::upper((string) Str::ulid())]);
        });

        Schema::table('activity_log', function (Blueprint $table): void {
            $table->unique('public_id', 'uq_activity_log_public_id');
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', function (Blueprint $table): void {
            $table->dropUnique('uq_activity_log_public_id');
            $table->dropColumn('public_id');
        });
    }
};
