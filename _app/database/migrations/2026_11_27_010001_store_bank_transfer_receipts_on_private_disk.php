<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A receipt is financial data and must stay off the public media disk (ODM-30): the file now lives on the private disk and the row
 * keeps its path, original name, type and size, like project request files. The old `media_id` column pointed at the public media
 * library and was never written; the table is rebuilt only while it is empty, so no record can be lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('bank_transfer_receipts')->exists()) {
            throw new RuntimeException('bank_transfer_receipts holds rows; migrate them by hand before rebuilding the table.');
        }

        Schema::dropIfExists('bank_transfer_receipts');

        CheckedTable::create('bank_transfer_receipts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('bank_transfer_payment_id');
            $table->string('uploaded_via', 32);
            $table->string('path', 255);
            $table->string('original_name', 255);
            $table->string('mime', 100);
            $table->unsignedInteger('size_kb');
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->dateTime('uploaded_at');
            $table->string('note', 500)->nullable();

            $table->unique('path', 'uq_bt_rcpt_path');
            $table->index(['bank_transfer_payment_id', 'uploaded_at'], 'ix_bt_rcpt_payment_time');
            $table->foreign('bank_transfer_payment_id', 'fk_bt_rcpt_payment')->references('id')->on('bank_transfer_payments')->restrictOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_bt_rcpt_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bt_rcpt_via' => "uploaded_via IN ('storefront','whatsapp','admin')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_transfer_receipts');

        CheckedTable::create('bank_transfer_receipts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('bank_transfer_payment_id');
            $table->string('uploaded_via', 32);
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->dateTime('uploaded_at');
            $table->string('note', 500)->nullable();

            $table->foreign('bank_transfer_payment_id', 'fk_bt_rcpt_payment')->references('id')->on('bank_transfer_payments')->restrictOnDelete();
            $table->foreign('media_id', 'fk_bt_rcpt_media')->references('id')->on('media')->restrictOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_bt_rcpt_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_bt_rcpt_via' => "uploaded_via IN ('storefront','whatsapp','admin')",
        ]);
    }
};
