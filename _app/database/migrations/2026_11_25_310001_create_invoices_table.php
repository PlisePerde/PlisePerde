<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Legal invoices are cut at the integrator, never by our own PDF (DOK-27, DOK-28). One order has one sale document
 * (operation_key); returns and cancellations are credit documents related to it (docs/04-database/schema/payments.md).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->string('kind', 32);
            $table->unsignedBigInteger('related_invoice_id')->nullable();
            $table->string('document_type', 32);
            $table->string('provider', 32);
            $table->string('provider_scope', 64);
            $table->string('provider_document_id', 128)->nullable();
            $table->string('document_number', 32)->nullable();
            $table->string('operation_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('status', 32)->default('pending');
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->bigInteger('total_minor');
            $table->bigInteger('tax_minor');
            $table->dateTime('issued_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_invoices_public_id');
            $table->unique('operation_key', 'uq_invoices_operation_key');
            $table->unique('document_number', 'uq_invoices_document_number');
            $table->unique(['provider', 'provider_scope', 'provider_document_id'], 'uq_invoices_provider_document');
            $table->foreign('order_id', 'fk_invoices_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('related_invoice_id', 'fk_invoices_related')->references('id')->on('invoices')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_invoices_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_invoices_kind' => "kind IN ('sale','return','cancellation')",
            'ck_invoices_type' => "document_type IN ('e_archive','e_invoice')",
            'ck_invoices_status' => "status IN ('pending','issued','failed','cancelled')",
            'ck_invoices_issued' => "status <> 'issued' OR (document_number IS NOT NULL AND issued_at IS NOT NULL)",
            'ck_invoices_credit' => "kind = 'sale' OR related_invoice_id IS NOT NULL",
            'ck_invoices_amounts' => 'total_minor >= 0 AND tax_minor >= 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
