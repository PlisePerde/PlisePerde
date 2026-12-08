<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the team wrote when it finished a survey or service visit: the result note and, for a visit without a customer
 * confirmation, the checklist answers (AO-01, ADR 0321). Additive.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CHECK = 'ck_appointments_completion_report_json';

    private const int BYTES = 65536;

    public function up(): void
    {
        Schema::table('appointments', static fn (Blueprint $table) => $table->json('completion_report')->nullable());

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('appointments', [self::CHECK => 'completion_report IS NULL OR (json_valid(completion_report) AND length(CAST(completion_report AS BLOB)) <= '.self::BYTES.')']);

            return;
        }

        DB::statement('ALTER TABLE appointments ADD CONSTRAINT '.self::CHECK.' CHECK (completion_report IS NULL OR JSON_STORAGE_SIZE(completion_report) <= '.self::BYTES.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('appointments', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE appointments DROP CHECK '.self::CHECK);
        }

        Schema::table('appointments', static fn (Blueprint $table) => $table->dropColumn('completion_report'));
    }
};
