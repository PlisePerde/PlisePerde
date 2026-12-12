<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A withdrawn commercial permission must reach the open abandoned-checkout series of that address at once (IYS-07). The generated
 * canonical address with an index replaces a scan of every open series.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abandoned_checkouts', function (Blueprint $table): void {
            $key = $table->string('contact_email_key', 254)->nullable()->virtualAs('lower(trim(contact_email))');

            // A key column compares byte by byte (DBC-21); SQLite already does and refuses the MySQL collation name (MIG-07).
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $key->collation('utf8mb4_0900_bin');
            }
            $table->index(['contact_email_key', 'status'], 'ix_abandoned_checkouts_email_key');
        });
    }

    public function down(): void
    {
        Schema::table('abandoned_checkouts', function (Blueprint $table): void {
            $table->dropIndex('ix_abandoned_checkouts_email_key');
        });
        Schema::table('abandoned_checkouts', function (Blueprint $table): void {
            $table->dropColumn('contact_email_key');
        });
    }
};
