<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Contract step of the removal of the appointment outcome "quote given" (ADR-0724): after Z301 emptied the value, the CHECK on
 * `appointments.outcome` accepts only the two outcomes that remain. A row that still holds the retired value stops the migration
 * (SqliteCheckRebuilder checks it on SQLite, MySQL refuses the constraint); nothing is rewritten here.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_appointments_outcome';

    private const string NARROW = "outcome IS NULL OR outcome IN ('order_placed', 'no_sale')";

    private const string WIDE = "outcome IS NULL OR outcome IN ('quote_given', 'order_placed', 'no_sale')";

    public function up(): void
    {
        $this->replace(self::NARROW);
    }

    public function down(): void
    {
        $this->replace(self::WIDE);
    }

    private function replace(string $rule): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('appointments', [self::CHECK]);
            SqliteCheckRebuilder::add('appointments', [self::CHECK => $rule]);

            return;
        }

        DB::statement('ALTER TABLE appointments DROP CHECK '.self::CHECK);
        DB::statement('ALTER TABLE appointments ADD CONSTRAINT '.self::CHECK.' CHECK ('.$rule.')');
    }
};
