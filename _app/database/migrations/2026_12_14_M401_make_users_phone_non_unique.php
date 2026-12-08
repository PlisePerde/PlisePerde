<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Several accounts may use one phone number (the member is only warned); the lookup index stays, the uniqueness goes.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('uq_users_phone');
            $table->index('phone', 'ix_users_phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex('ix_users_phone');
            $table->unique('phone', 'uq_users_phone');
        });
    }
};
