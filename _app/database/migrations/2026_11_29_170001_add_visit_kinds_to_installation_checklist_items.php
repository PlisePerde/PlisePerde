<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The visit kinds a checklist item belongs to (AO-01). Empty means installation only, so the existing items stop being asked on
 * survey and service visits. Additive.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CHECK = 'ck_installation_checklist_items_visit_kinds_json';

    private const int BYTES = 1024;

    public function up(): void
    {
        Schema::table('installation_checklist_items', static fn (Blueprint $table) => $table->json('visit_kinds')->nullable());

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('installation_checklist_items', [self::CHECK => 'visit_kinds IS NULL OR (json_valid(visit_kinds) AND length(CAST(visit_kinds AS BLOB)) <= '.self::BYTES.')']);

            return;
        }

        DB::statement('ALTER TABLE installation_checklist_items ADD CONSTRAINT '.self::CHECK.' CHECK (visit_kinds IS NULL OR JSON_STORAGE_SIZE(visit_kinds) <= '.self::BYTES.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('installation_checklist_items', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE installation_checklist_items DROP CHECK '.self::CHECK);
        }

        Schema::table('installation_checklist_items', static fn (Blueprint $table) => $table->dropColumn('visit_kinds'));
    }
};
