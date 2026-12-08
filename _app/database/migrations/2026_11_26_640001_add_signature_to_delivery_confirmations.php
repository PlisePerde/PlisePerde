<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The customer's drawn signature on the delivery confirmation (HZM-40): a path on the private disk, never a public file.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('delivery_confirmations', function (Blueprint $table): void {
            $table->string('signature_path', 255)->nullable()->after('signer_name');
        });
    }

    public function down(): void
    {
        Schema::table('delivery_confirmations', function (Blueprint $table): void {
            $table->dropColumn('signature_path');
        });
    }
};
