<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The display order of the six page-bound tables created after W4001 gets the same lower bound (conventions.md §3, "Sıra, puan,
 * gün sayısı": bounds by CHECK). Additive on both engines; existing rows are counted first and the migration stops with the
 * number instead of altering anything.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string RULE = 'sort_order >= 0';

    /** @var list<string> */
    private const array TABLES = ['brands', 'catalog_pages', 'mountings', 'service_offerings', 'service_regions', 'usage_areas'];

    public function up(): void
    {
        $broken = [];

        foreach (self::TABLES as $table) {
            $count = DB::table($table)->whereRaw('NOT ('.self::RULE.')')->count();

            if ($count > 0) {
                $broken[] = "{$table}: {$count}";
            }
        }

        if ($broken !== []) {
            throw new RuntimeException('Rows hold a negative sort_order, fix them first: '.implode('; ', $broken));
        }

        foreach (self::TABLES as $table) {
            $name = $this->constraint($table);

            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, [$name => self::RULE]);

                continue;
            }

            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$name} CHECK (".self::RULE.')');
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $name = $this->constraint($table);

            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, [$name]);

                continue;
            }

            DB::statement("ALTER TABLE {$table} DROP CHECK {$name}");
        }
    }

    private function constraint(string $table): string
    {
        return "ck_{$table}_sort_order";
    }
};
