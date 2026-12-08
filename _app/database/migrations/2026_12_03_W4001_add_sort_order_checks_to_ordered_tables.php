<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Display order columns get the lower bound the type table promises (conventions.md §3, "Sıra, puan, gün sayısı": bounds by
 * CHECK); `locales` already holds it. Additive on both engines. Existing rows are counted first and the migration stops with
 * the number instead of altering anything.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string RULE = 'sort_order >= 0';

    /** @var list<string> */
    private const array TABLES = [
        'banners', 'categories', 'category_filters', 'category_product', 'countries', 'installation_checklist_items', 'media_folders',
        'menu_items', 'offers', 'option_groups', 'options', 'product_option_groups', 'product_options', 'product_variants', 'provinces',
        'quality_checklist_items', 'shipping_carriers', 'zones',
    ];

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
