<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Claiming guest orders after verification looks contacts up by address; without an index that is a full scan of the table. The
 * column keeps the connection's case-insensitive collation, so a plain equality finds every spelling (ADR 0028).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_contacts', function (Blueprint $table): void {
            $table->index('email', 'ix_order_contacts_email');
        });
    }

    public function down(): void
    {
        Schema::table('order_contacts', function (Blueprint $table): void {
            $table->dropIndex('ix_order_contacts_email');
        });
    }
};
