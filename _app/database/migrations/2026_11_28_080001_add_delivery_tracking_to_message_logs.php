<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BLD-46 and BLD-47: a message with a persistent key has one row that counts its attempts, and a message the gate
 * held back is recorded as `skipped` (channel closed, blocked address, no permission) or `blocked` (broken template).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string OLD_STATUSES = "status in ('queued', 'sent', 'delivered', 'failed', 'bounced', 'opened', 'clicked')";

    private const string NEW_STATUSES = "status in ('queued', 'sent', 'delivered', 'failed', 'bounced', 'opened', 'clicked', 'skipped', 'blocked')";

    public function up(): void
    {
        $this->replaceStatusCheck(self::NEW_STATUSES);

        Schema::table('message_logs', function (Blueprint $table): void {
            $table->unsignedSmallInteger('attempt_count')->default(1)->after('error_code');
            $table->string('dedup_key', 190)->nullable()->after('attempt_count');
            $table->unique('dedup_key', 'uq_message_logs_dedup');
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->dropUnique('uq_message_logs_dedup');
            $table->dropColumn(['attempt_count', 'dedup_key']);
        });

        $this->replaceStatusCheck(self::OLD_STATUSES);
    }

    private function replaceStatusCheck(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('message_logs', ['ck_message_logs_status']);
            SqliteCheckRebuilder::add('message_logs', ['ck_message_logs_status' => $expression]);

            return;
        }

        DB::statement('ALTER TABLE message_logs DROP CHECK ck_message_logs_status');
        DB::statement("ALTER TABLE message_logs ADD CONSTRAINT ck_message_logs_status CHECK ({$expression})");
    }
};
