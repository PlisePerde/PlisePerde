<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The optional T.C. identity number of an address-book entry (CK-006). It is personal data (KVKK), so it is stored encrypted by the
 * model's `encrypted` cast: the column holds the ciphertext, which is far longer than the 11 digits. Additive and nullable;
 * docs/04-database/schema/customers.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_addresses', static function (Blueprint $table): void {
            $table->text('national_id')->nullable()->after('tax_number');
        });
    }

    public function down(): void
    {
        Schema::table('customer_addresses', static fn (Blueprint $table) => $table->dropColumn('national_id'));
    }
};
