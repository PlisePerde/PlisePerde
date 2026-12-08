<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Writing direction of a language (docs/04-database/schema/core.md "locales", translation.md CEV-30): the storefront prints
 * `dir="rtl"` from it.
 */
return new class extends Migration
{
    private const string CHECK = "direction IN ('ltr', 'rtl')";

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            // SQLite takes a CHECK only together with the column it is added with (MIG-08).
            DB::statement("ALTER TABLE locales ADD COLUMN direction VARCHAR(3) NOT NULL DEFAULT 'ltr' CONSTRAINT ck_locales_direction CHECK (".self::CHECK.')');

            return;
        }

        Schema::table('locales', function (Blueprint $table): void {
            $table->string('direction', 3)->default('ltr')->collation('utf8mb4_0900_bin')->after('name');
        });

        DB::statement('ALTER TABLE locales ADD CONSTRAINT ck_locales_direction CHECK ('.self::CHECK.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement('ALTER TABLE locales DROP CHECK ck_locales_direction');
        }

        Schema::table('locales', function (Blueprint $table): void {
            $table->dropColumn('direction');
        });
    }
};
