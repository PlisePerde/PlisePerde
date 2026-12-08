<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * H-03: every short bank movement of a transfer stays on record, so money that arrived in parts can be seen and added up.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('bank_transfer_short_movements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('bank_transfer_payment_id');
            $table->bigInteger('amount_minor');
            $table->date('received_on');
            $table->string('note', 500)->nullable();
            $table->unsignedBigInteger('recorded_by_user_id')->nullable();
            $table->dateTime('created_at');

            $table->index(['bank_transfer_payment_id', 'id'], 'ix_bt_short_payment');
            $table->foreign('bank_transfer_payment_id', 'fk_bt_short_payment')->references('id')->on('bank_transfer_payments')->restrictOnDelete();
            $table->foreign('recorded_by_user_id', 'fk_bt_short_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bt_short_amount' => 'amount_minor > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfer_short_movements');
    }
};
