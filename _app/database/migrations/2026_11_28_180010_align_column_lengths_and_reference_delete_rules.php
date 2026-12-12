<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brings column lengths to the one length per class of conventions.md section 3 and makes reference data restrict its deletion
 * (section 7): reference rows are switched off, never deleted. SQLite enforces no length, so only MySQL changes columns; widening
 * keeps every value, and narrowing `users.email` to the RFC limit of 254 stops with MySQL's own error if a longer value exists.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** table => column => [MySQL definition after, MySQL definition before] */
    private const array LENGTHS = [
        'users' => ['email' => ['VARCHAR(254) NOT NULL', 'VARCHAR(255) NOT NULL']],
        'customer_addresses' => ['company_name' => ['VARCHAR(255) NULL', 'VARCHAR(200) NULL'], 'tax_number' => ['VARCHAR(20) NULL', 'VARCHAR(16) NULL']],
        'dealer_applications' => ['company_name' => ['VARCHAR(255) NOT NULL', 'VARCHAR(150) NOT NULL']],
        'project_requests' => ['company_name' => ['VARCHAR(255) NOT NULL', 'VARCHAR(150) NOT NULL']],
        'ai_generations' => ['status' => ["VARCHAR(32) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'generated'", "VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'generated'"]],
        'iys_sync_jobs' => ['status' => ["VARCHAR(32) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'pending'", "VARCHAR(16) COLLATE utf8mb4_0900_bin NOT NULL DEFAULT 'pending'"]],
        'order_buyer_keys' => ['kind' => ['VARCHAR(32) COLLATE utf8mb4_0900_bin NOT NULL', 'VARCHAR(8) COLLATE utf8mb4_0900_bin NOT NULL']],
        'indexnow_urls' => ['url' => ['VARCHAR(2048) NOT NULL', 'VARCHAR(2000) NOT NULL']],
    ];

    /**
     * @var list<array{table: string, column: string, references: string, name: string, before: 'cascade'|'set null'}>
     */
    private const array REFERENCES = [
        ['table' => 'appointments', 'column' => 'province_id', 'references' => 'provinces', 'name' => 'fk_appointments_province', 'before' => 'set null'],
        ['table' => 'appointments', 'column' => 'district_id', 'references' => 'districts', 'name' => 'fk_appointments_district', 'before' => 'set null'],
        ['table' => 'offers', 'column' => 'zone_id', 'references' => 'zones', 'name' => 'fk_offers_zone', 'before' => 'set null'],
        ['table' => 'promotion_eligibilities', 'column' => 'zone_id', 'references' => 'zones', 'name' => 'fk_promotion_eligibilities_zone', 'before' => 'cascade'],
    ];

    public function up(): void
    {
        $this->lengths(0);

        foreach (self::REFERENCES as $link) {
            $this->deleteRule($link, $link['before'], 'restrict');
        }
    }

    public function down(): void
    {
        foreach (self::REFERENCES as $link) {
            $this->deleteRule($link, 'restrict', $link['before']);
        }

        $this->lengths(1);
    }

    private function lengths(int $side): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        foreach (self::LENGTHS as $table => $columns) {
            $changes = array_map(static fn (string $column, array $definitions): string => "MODIFY {$column} {$definitions[$side]}", array_keys($columns), $columns);
            DB::statement("ALTER TABLE {$table} ".implode(', ', $changes));
        }
    }

    /**
     * @param  array{table: string, column: string, references: string, name: string, before: string}  $link
     */
    private function deleteRule(array $link, string $from, string $to): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::setForeignKeyDeleteAction($link['table'], $link['column'], $from, $to);

            return;
        }

        Schema::table($link['table'], static function (Blueprint $table) use ($link): void {
            $table->dropForeign($link['name']);
        });
        Schema::table($link['table'], static function (Blueprint $table) use ($link, $to): void {
            $table->foreign($link['column'], $link['name'])->references('id')->on($link['references'])->onDelete($to);
        });
    }
};
