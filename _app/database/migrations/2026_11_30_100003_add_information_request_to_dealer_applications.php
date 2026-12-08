<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * W-05: an application can wait for more information from the applicant before it is decided.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string CHECK = 'ck_dealer_applications_status';

    public function up(): void
    {
        Schema::table('dealer_applications', function (Blueprint $table): void {
            $table->string('info_request_note', 500)->nullable()->after('status');
            $table->dateTime('info_requested_at')->nullable()->after('info_request_note');
        });
        $this->replace("status in ('new', 'info_requested', 'approved', 'rejected')");
    }

    public function down(): void
    {
        // A row still waiting for information stops the rollback: the old rule cannot hold it.
        $this->replace("status in ('new', 'approved', 'rejected')");
        Schema::table('dealer_applications', function (Blueprint $table): void {
            $table->dropColumn(['info_request_note', 'info_requested_at']);
        });
    }

    private function replace(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('dealer_applications', [self::CHECK]);
            SqliteCheckRebuilder::add('dealer_applications', [self::CHECK => $expression]);

            return;
        }

        DB::statement('ALTER TABLE dealer_applications DROP CHECK '.self::CHECK);
        DB::statement('ALTER TABLE dealer_applications ADD CONSTRAINT '.self::CHECK.' CHECK ('.$expression.')');
    }
};
