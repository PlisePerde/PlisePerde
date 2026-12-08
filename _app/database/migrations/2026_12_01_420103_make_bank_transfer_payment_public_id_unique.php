<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_transfer_payments', static fn (Blueprint $table) => $table->unique('public_id', 'uq_bank_transfer_payments_public_id'));
    }

    public function down(): void
    {
        Schema::table('bank_transfer_payments', static fn (Blueprint $table) => $table->dropUnique('uq_bank_transfer_payments_public_id'));
    }
};
