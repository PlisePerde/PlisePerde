<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Data-subject requests also cover portability, learning the recipients, informing them of a correction or erasure (KVKK
 * art. 11 d-f), restriction (GDPR art. 18), and a request whose sender could not be verified closes as such (KVG-19).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array CHECKS = [
        'ck_privacy_requests_kind' => [
            "kind in ('export', 'erasure', 'rectification', 'objection', 'portability', 'recipients', 'notify_recipients', 'restriction')",
            "kind in ('export', 'erasure', 'rectification', 'objection')",
        ],
        'ck_privacy_requests_status' => [
            "status in ('received', 'verifying', 'in_progress', 'completed', 'rejected', 'rejected_unverified')",
            "status in ('received', 'verifying', 'in_progress', 'completed', 'rejected')",
        ],
    ];

    public function up(): void
    {
        $this->replace(0);
    }

    public function down(): void
    {
        $this->replace(1);
    }

    private function replace(int $version): void
    {
        $checks = array_map(static fn (array $expressions): string => $expressions[$version], self::CHECKS);

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('privacy_requests', array_keys($checks));
            SqliteCheckRebuilder::add('privacy_requests', $checks);

            return;
        }

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE privacy_requests DROP CHECK {$name}");
            DB::statement("ALTER TABLE privacy_requests ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }
};
