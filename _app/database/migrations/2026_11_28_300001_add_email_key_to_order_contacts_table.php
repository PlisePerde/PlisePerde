<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The canonical form of the contact address (trimmed, ASCII lower case, as EmailKey writes it) as a generated column, so guest
 * orders are found through an index instead of `LOWER(email)` over the whole table. The database derives it, so no writer changes.
 * SQLite lowers ASCII only, exactly like EmailKey; MySQL lowers every letter and compares with its case-insensitive collation, which
 * only widens the candidates the reader then filters with EmailKey.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_contacts', function (Blueprint $table): void {
            $key = $table->string('email_key', 254)->nullable()->virtualAs('lower(trim(email))');

            // A key column compares byte by byte (DBC-21); SQLite already does and refuses the MySQL collation name (MIG-07).
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $key->collation('utf8mb4_0900_bin');
            }
            $table->index('email_key', 'ix_order_contacts_email_key');
        });
    }

    public function down(): void
    {
        Schema::table('order_contacts', function (Blueprint $table): void {
            $table->dropIndex('ix_order_contacts_email_key');
        });
        Schema::table('order_contacts', function (Blueprint $table): void {
            $table->dropColumn('email_key');
        });
    }
};
