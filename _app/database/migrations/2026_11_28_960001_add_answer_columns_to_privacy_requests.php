<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The written answer a data-subject request was closed with (how it was given, its words and when) and the moment a data
 * export was prepared for it (KVKK m. 13).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('privacy_requests', function (Blueprint $table): void {
            $column = $table->string('response_channel', 16)->nullable();

            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $column->collation('utf8mb4_0900_bin');
            }

            $table->text('response_text')->nullable();
            $table->dateTime('responded_at')->nullable();
            $table->dateTime('export_prepared_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('privacy_requests', static fn (Blueprint $table) => $table->dropColumn(['response_channel', 'response_text', 'responded_at', 'export_prepared_at']));
    }
};
