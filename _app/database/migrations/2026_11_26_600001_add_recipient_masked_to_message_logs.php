<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Support needs to recognise a recipient without reading the address: the log keeps a masked form next to the hash (BLD-48).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->string('recipient_masked', 128)->nullable()->after('recipient_key');
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->dropColumn('recipient_masked');
        });
    }
};
