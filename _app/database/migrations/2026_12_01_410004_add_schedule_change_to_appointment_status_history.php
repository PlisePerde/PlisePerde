<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A history row says what the visit time and the team were before and after the change, so "moved from Tuesday to
 * Friday, team A to team B" can be read back (HZM-22).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->keepingChecks('appointment_status_history', static function (): void {
            Schema::table('appointment_status_history', function (Blueprint $table): void {
                $table->dateTime('from_start_at')->nullable();
                $table->dateTime('to_start_at')->nullable();
                $table->unsignedBigInteger('from_team_id')->nullable();
                $table->unsignedBigInteger('to_team_id')->nullable();
                $table->foreign('from_team_id', 'fk_appointment_history_from_team')->references('id')->on('installation_teams')->nullOnDelete();
                $table->foreign('to_team_id', 'fk_appointment_history_to_team')->references('id')->on('installation_teams')->nullOnDelete();
            });
        });
    }

    public function down(): void
    {
        $this->keepingChecks('appointment_status_history', static function (): void {
            Schema::table('appointment_status_history', function (Blueprint $table): void {
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['from_team_id'] : 'fk_appointment_history_from_team');
                $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['to_team_id'] : 'fk_appointment_history_to_team');
                $table->dropColumn(['from_start_at', 'to_start_at', 'from_team_id', 'to_team_id']);
            });
        });
    }

    /**
     * Adding a foreign key rebuilds a SQLite table without its CHECKs, so they are read first and put back (MIG-21).
     */
    private function keepingChecks(string $table, Closure $change): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $change();

            return;
        }

        $checks = SqliteCheckRebuilder::checks($table);
        $change();
        SqliteCheckRebuilder::add($table, $checks);
    }
};
