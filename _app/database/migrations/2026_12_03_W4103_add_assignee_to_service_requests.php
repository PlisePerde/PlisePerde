<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The staff member responsible for a service request (AC-05): shown in the list, filtered by "mine". Additive and nullable, so
 * every existing request stays unassigned until somebody takes it. docs/04-database/schema/customers.md (service_requests).
 */
return new class extends Migration
{
    /** The SQLite rebuild that adds the foreign key switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string INDEX = 'ix_service_requests_assignee';

    private const string FOREIGN_KEY = 'fk_service_requests_assignee';

    public function up(): void
    {
        Schema::table('service_requests', static function (Blueprint $table): void {
            $table->unsignedBigInteger('assigned_user_id')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('service_requests', 'assigned_user_id', 'users', 'id', 'set null');
            Schema::table('service_requests', static fn (Blueprint $table) => $table->index('assigned_user_id', self::INDEX));

            return;
        }

        Schema::table('service_requests', static function (Blueprint $table): void {
            $table->index('assigned_user_id', self::INDEX);
            $table->foreign('assigned_user_id', self::FOREIGN_KEY)->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('service_requests', static fn (Blueprint $table) => $table->dropIndex(self::INDEX));
            SqliteCheckRebuilder::dropForeignKey('service_requests', 'assigned_user_id', 'users');
        } else {
            Schema::table('service_requests', static function (Blueprint $table): void {
                $table->dropForeign(self::FOREIGN_KEY);
                $table->dropIndex(self::INDEX);
            });
        }

        Schema::table('service_requests', static fn (Blueprint $table) => $table->dropColumn('assigned_user_id'));
    }
};
