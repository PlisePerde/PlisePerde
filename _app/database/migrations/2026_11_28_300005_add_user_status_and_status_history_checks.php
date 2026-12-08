<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Status and kind columns carry a CHECK with their closed value set (DBC-26): the account status, which was only guarded by the
 * model, and the from/to columns of the three status histories, which accept exactly the states of the record they describe.
 * The anonymised flag and its time always travel together (SCR-12).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string ORDER = "'pending_payment','placed','in_production','quality_check','packed','shipped','delivered','completed','cancelled'";

    private const string JOB = "'queued','scheduled','in_progress','done','qc_passed','rework','cancelled'";

    private const string APPOINTMENT = "'requested','confirmed','rescheduled','in_progress','completed','disputed','no_show','cancelled'";

    /**
     * @return array<string, array<string, string>> table => constraint name => expression
     */
    private function checks(): array
    {
        return [
            'users' => [
                'ck_users_status' => "status IN ('active','suspended','anonymized')",
                'ck_users_anonymized' => "(status = 'anonymized' AND anonymized_at IS NOT NULL) OR (status <> 'anonymized' AND anonymized_at IS NULL)",
            ],
            'order_status_history' => [
                'ck_osh_from_status' => 'from_status IS NULL OR from_status IN ('.self::ORDER.')',
                'ck_osh_to_status' => 'to_status IN ('.self::ORDER.')',
            ],
            'production_job_events' => [
                'ck_pje_from_status' => 'from_status IS NULL OR from_status IN ('.self::JOB.')',
                'ck_pje_to_status' => 'to_status IN ('.self::JOB.')',
            ],
            'appointment_status_history' => [
                'ck_ash_from_status' => 'from_status IS NULL OR from_status IN ('.self::APPOINTMENT.')',
                'ck_ash_to_status' => 'to_status IN ('.self::APPOINTMENT.')',
            ],
        ];
    }

    public function up(): void
    {
        foreach ($this->checks() as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, $checks);

                continue;
            }

            foreach ($checks as $name => $expression) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->checks() as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, array_keys($checks));

                continue;
            }

            foreach (array_keys($checks) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            }
        }
    }
};
