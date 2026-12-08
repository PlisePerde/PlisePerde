<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lower bound of the order snapshot text, held by the schema (DBS-02, DBC-29). `ck_order_contacts_channel` only asked for a
 * non-NULL e-mail or phone, so an empty string passed as a channel; the address lines of a snapshot are required text and an empty
 * one is no address. Anonymisation writes NULL for the contact channels and a mask for the address line (RET-07), never an empty
 * string, so the rules do not touch it. A row that already breaks a rule stops the migration; nothing is rewritten.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** table => constraint => expression */
    private const array CHECKS = [
        'order_contacts' => [
            'ck_order_contacts_email_filled' => 'email IS NULL OR length(trim(email)) > 0',
            'ck_order_contacts_phone_filled' => 'phone IS NULL OR length(trim(phone)) > 0',
        ],
        'order_addresses' => [
            'ck_order_addresses_lines_filled' => 'length(trim(address_line1)) > 0 AND length(trim(province_name)) > 0 AND length(trim(district_name)) > 0',
        ],
    ];

    public function up(): void
    {
        foreach (self::CHECKS as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, $checks);

                continue;
            }

            foreach ($checks as $name => $expression) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK ({$expression})");
            }
        }
    }

    public function down(): void
    {
        foreach (self::CHECKS as $table => $checks) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, array_keys($checks));

                continue;
            }

            foreach (array_keys($checks) as $name) {
                DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
            }
        }
    }
};
