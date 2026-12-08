<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A draft price table can be put in force at a chosen later time (AH-05, ADR 0321): when, and who asked for it. Additive.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('price_matrices', static function (Blueprint $table): void {
            $table->dateTime('activate_at')->nullable();
            $table->unsignedBigInteger('activation_scheduled_by_user_id')->nullable();
            $table->index('activate_at', 'ix_price_matrices_activate_at');
        });

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('price_matrices', 'activation_scheduled_by_user_id', 'users', 'id', 'set null');

            return;
        }

        Schema::table('price_matrices', static fn (Blueprint $table) => $table->foreign('activation_scheduled_by_user_id', 'fk_price_matrices_scheduler')->references('id')->on('users')->nullOnDelete());
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('price_matrices', 'activation_scheduled_by_user_id', 'users');
        } else {
            Schema::table('price_matrices', static fn (Blueprint $table) => $table->dropForeign('fk_price_matrices_scheduler'));
        }

        Schema::table('price_matrices', static function (Blueprint $table): void {
            $table->dropIndex('ix_price_matrices_activate_at');
            $table->dropColumn(['activate_at', 'activation_scheduled_by_user_id']);
        });
    }
};
