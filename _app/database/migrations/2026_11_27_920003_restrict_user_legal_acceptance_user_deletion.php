<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The membership acceptance is legal evidence: a user row is never hard-deleted (accounts are anonymised, RET-04, SCR-12),
 * and if one ever is, the database now refuses instead of silently erasing the proof (ADR 0080). SQLite cannot drop a
 * foreign key by name, so fresh installs get RESTRICT from the create migration and this one converts existing MySQL databases.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('user_legal_acceptances', function (Blueprint $table): void {
            $table->dropForeign('fk_ula_user');
            $table->foreign('user_id', 'fk_ula_user')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('user_legal_acceptances', function (Blueprint $table): void {
            $table->dropForeign('fk_ula_user');
            $table->foreign('user_id', 'fk_ula_user')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
