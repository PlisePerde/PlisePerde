<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Warranty terms are addressed in the admin panel by an upper-case ULID, never by the internal id (ADM-03, DBC-19).
 */
return new class extends Migration
{
    public function up(): void
    {
        $binary = DB::getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_0900_bin';

        Schema::table('warranty_policies', function (Blueprint $table) use ($binary): void {
            $table->char('public_id', 26)->collation($binary)->nullable()->after('id');
        });

        DB::table('warranty_policies')->whereNull('public_id')->orderBy('id')->each(static function (object $row): void {
            DB::table('warranty_policies')->where('id', $row->id)->update(['public_id' => Str::upper((string) Str::ulid())]);
        });

        Schema::table('warranty_policies', function (Blueprint $table): void {
            $table->unique('public_id', 'uq_warranty_policies_public_id');
        });
    }

    public function down(): void
    {
        Schema::table('warranty_policies', function (Blueprint $table): void {
            $table->dropUnique('uq_warranty_policies_public_id');
            $table->dropColumn('public_id');
        });
    }
};
