<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A customer's request to cancel an order that is paid but not shipped (SPR-19, SPR-24): it waits for the staff decision, the order
 * keeps its status until then. One request per order.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_cancellation_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('channel', 32);
            $table->string('reason', 500)->nullable();
            $table->dateTime('created_at');

            $table->unique('order_id', 'uq_ocr_order');
            $table->foreign('order_id', 'fk_ocr_order')->references('id')->on('orders')->restrictOnDelete();
        }, [
            'ck_ocr_channel' => "channel IN ('storefront','whatsapp','phone')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_cancellation_requests');
    }
};
