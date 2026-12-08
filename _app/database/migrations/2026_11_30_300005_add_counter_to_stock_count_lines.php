<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Who counted a line and when (AX-04, ADR 0321): a large difference may not be approved by the person who counted. Lines counted
 * before stay without a counter. Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('stock_count_lines', static function (Blueprint $table): void {
            $table->unsignedBigInteger('counted_by_user_id')->nullable();
            $table->dateTime('counted_at')->nullable();
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('stock_count_lines', 'counted_by_user_id', 'users', 'id', 'set null');

            return;
        }

        Schema::table('stock_count_lines', static fn (Blueprint $table) => $table->foreign('counted_by_user_id', 'fk_stock_count_lines_counter')->references('id')->on('users')->nullOnDelete());
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('stock_count_lines', 'counted_by_user_id', 'users');
        } else {
            Schema::table('stock_count_lines', static fn (Blueprint $table) => $table->dropForeign('fk_stock_count_lines_counter'));
        }

        Schema::table('stock_count_lines', static fn (Blueprint $table) => $table->dropColumn(['counted_by_user_id', 'counted_at']));
    }
};
