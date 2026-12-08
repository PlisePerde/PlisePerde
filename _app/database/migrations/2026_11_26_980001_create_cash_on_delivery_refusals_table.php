<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cash-on-delivery refusal marks (ODM-39, docs/04-database/schema/payments.md §3.1). One row per refused order; the customer
 * is recognised by account or by a keyed hash of the e-mail, never by the raw address.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('cash_on_delivery_refusals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->char('subject_key', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('recorded_by_user_id')->nullable();
            $table->string('note', 500);
            $table->dateTime('created_at');

            $table->unique('order_id', 'uq_cod_refusals_order');
            $table->index('subject_key', 'ix_cod_refusals_subject');
            $table->index('user_id', 'ix_cod_refusals_user');
            $table->foreign('order_id', 'fk_cod_refusals_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('user_id', 'fk_cod_refusals_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('recorded_by_user_id', 'fk_cod_refusals_recorder')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_on_delivery_refusals');
    }
};
