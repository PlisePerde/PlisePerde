<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the customer was told by e-mail that the legal document is issued (TCB-18). Set once by a conditional update, so a
 * repeated event never sends a second e-mail for the same document; empty while not sent (no address, or a failed send).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dateTime('emailed_at')->nullable()->after('issued_at');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table): void {
            $table->dropColumn('emailed_at');
        });
    }
};
