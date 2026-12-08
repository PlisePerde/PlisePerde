<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The light class of the chosen fabric as it was when the line was ordered (KAT-16): the class is derived from the fabric and
 * may be corrected in the catalogue later, while the order keeps what was sold.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('light_transmission_key', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('light_transmission_key');
        });
    }
};
