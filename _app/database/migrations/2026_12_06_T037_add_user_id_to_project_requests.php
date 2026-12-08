<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A corporate project request sent while signed in belongs to that member (`user_id`), so /teklifler/ can show its progress (TD-037).
 * Requests of visitors keep `user_id` empty; `converted_user_id` stays the account the desk made from a visitor's request. Additive.
 * docs/04-database/schema/b2b.md (project_requests).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        $checks = $this->checks();

        Schema::table('project_requests', static function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->after('locale');
            $table->index(['user_id', 'received_at'], 'ix_project_requests_user');
            $table->foreign('user_id', 'fk_project_requests_user')->references('id')->on('users')->nullOnDelete();
        });

        $this->restoreChecks($checks);
    }

    public function down(): void
    {
        $checks = $this->checks();

        Schema::table('project_requests', static function (Blueprint $table): void {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['user_id'] : 'fk_project_requests_user');
            $table->dropIndex('ix_project_requests_user');
            $table->dropColumn('user_id');
        });

        $this->restoreChecks($checks);
    }

    /**
     * SQLite rebuilds the table for a foreign key or a dropped column and loses its CHECK constraints (MIG-05).
     *
     * @return array<string, string>
     */
    private function checks(): array
    {
        return DB::getDriverName() === 'sqlite' ? SqliteCheckRebuilder::checks('project_requests') : [];
    }

    /**
     * @param  array<string, string>  $checks
     */
    private function restoreChecks(array $checks): void
    {
        if ($checks !== []) {
            SqliteCheckRebuilder::add('project_requests', $checks);
        }
    }
};
