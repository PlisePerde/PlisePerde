<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The severity class of a reconciliation finding (DF-04): info, warning or critical. The review queues sort and filter by it. Rows
 * written before this migration count as warnings. Additive: nothing is rewritten.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_recon_findings_severity';

    private const string RULE = "severity IN ('info','warning','critical')";

    public function up(): void
    {
        Schema::table('reconciliation_findings', function (Blueprint $table): void {
            $column = $table->string('severity', 16)->default('warning')->after('status');

            if (DB::getDriverName() !== 'sqlite') {
                $column->collation('utf8mb4_0900_bin');
            }
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('reconciliation_findings', [self::CHECK => self::RULE]);

            return;
        }

        DB::statement('ALTER TABLE reconciliation_findings ADD CONSTRAINT '.self::CHECK.' CHECK ('.self::RULE.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('reconciliation_findings', [self::CHECK]);
        } else {
            DB::statement('ALTER TABLE reconciliation_findings DROP CHECK '.self::CHECK);
        }

        Schema::table('reconciliation_findings', function (Blueprint $table): void {
            $table->dropColumn('severity');
        });
    }
};
