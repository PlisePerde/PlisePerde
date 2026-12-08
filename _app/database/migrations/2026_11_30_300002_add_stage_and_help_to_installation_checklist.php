<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The stage of a checklist item and its short help text per language (AO-03). Existing items belong to the work itself. Additive.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CHECK = 'ck_installation_checklist_items_stage';

    private const string EXPRESSION = "stage IN ('before', 'work', 'handover')";

    public function up(): void
    {
        Schema::table('installation_checklist_items', static fn (Blueprint $table) => $table->string('stage', 16)->default('work'));
        Schema::table('installation_checklist_item_translations', static fn (Blueprint $table) => $table->string('help_text', 300)->nullable());

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('installation_checklist_items', [self::CHECK => self::EXPRESSION]);

            return;
        }

        DB::statement('ALTER TABLE installation_checklist_items ADD CONSTRAINT '.self::CHECK.' CHECK ('.self::EXPRESSION.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('installation_checklist_items', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE installation_checklist_items DROP CHECK '.self::CHECK);
        }

        Schema::table('installation_checklist_item_translations', static fn (Blueprint $table) => $table->dropColumn('help_text'));
        Schema::table('installation_checklist_items', static fn (Blueprint $table) => $table->dropColumn('stage'));
    }
};
