<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * H-06: incoming money read from a bank's export, waiting to be matched to a bank transfer by a person. `line_hash` keeps the
 * same movement from being taken twice when two exports overlap.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('bank_statement_lines', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin')->unique('uq_bank_lines_public_id');
            $table->char('line_hash', 64)->collation('utf8mb4_0900_bin')->unique('uq_bank_lines_hash');
            $table->date('booked_on');
            $table->bigInteger('amount_minor');
            $table->char('currency_code', 3);
            $table->string('description', 500);
            $table->string('payer', 190)->nullable();
            $table->string('status', 32)->collation('utf8mb4_0900_bin')->default('open');
            $table->unsignedBigInteger('bank_transfer_payment_id')->nullable();
            $table->unsignedBigInteger('imported_by_user_id')->nullable();
            $table->dateTime('imported_at');
            $table->unsignedBigInteger('decided_by_user_id')->nullable();
            $table->dateTime('decided_at')->nullable();

            // The list opens on the waiting movements, newest first.
            $table->index(['status', 'id'], 'ix_bank_lines_status');
            $table->unique('bank_transfer_payment_id', 'uq_bank_lines_payment');
            $table->foreign('bank_transfer_payment_id', 'fk_bank_lines_payment')->references('id')->on('bank_transfer_payments')->restrictOnDelete();
            $table->foreign('imported_by_user_id', 'fk_bank_lines_importer')->references('id')->on('users')->nullOnDelete();
            $table->foreign('decided_by_user_id', 'fk_bank_lines_decider')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bank_lines_status' => "status IN ('open', 'matched', 'dismissed')",
            'ck_bank_lines_amount' => 'amount_minor > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_statement_lines');
    }
};
