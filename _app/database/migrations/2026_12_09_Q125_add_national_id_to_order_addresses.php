<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The T.C. identity number a member saved with an address and chose for the order, copied to the invoice address (Q-125). It is
 * personal data (KVKK): the column holds the ciphertext of the model-compatible `encrypted` cast (hence TEXT), is nullable and
 * additive, and is emptied when the order's personal data is anonymised. docs/04-database/schema/cart-orders.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_addresses', static function (Blueprint $table): void {
            $table->text('national_id')->nullable()->after('tax_number');
        });
    }

    public function down(): void
    {
        Schema::table('order_addresses', static fn (Blueprint $table) => $table->dropColumn('national_id'));
    }
};
