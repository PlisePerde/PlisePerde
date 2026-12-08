<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The quantity refused at the door and why now sit on the receipt line (DBS-04-0036), and the written reason of an over-receipt sits on
 * the receipt itself (DOM-04-0236) instead of only inside the free text note. Additive: existing receipts keep a zero rejected quantity.
 * docs/04-database/schema/inventory-production.md, ADR-0402.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_receipt_items', function (Blueprint $table): void {
            $table->bigInteger('rejected_qty')->default(0);
            $table->string('reject_reason', 200)->nullable();
        });
        Schema::table('goods_receipts', fn (Blueprint $table) => $table->string('over_receipt_reason', 500)->nullable());
    }

    public function down(): void
    {
        Schema::table('goods_receipts', fn (Blueprint $table) => $table->dropColumn('over_receipt_reason'));
        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->dropColumn(['rejected_qty', 'reject_reason']));
    }
};
