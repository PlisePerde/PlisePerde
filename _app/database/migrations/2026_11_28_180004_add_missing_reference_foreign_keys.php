<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reference foreign keys the schema documents promise and no earlier migration added: translation and preference locales (SCR-01),
 * the content targets of `slugs`, and the currency of segment rules and measurement reviews. Additive on both engines; every link
 * is checked for orphan rows first and the migration stops with their count, so nothing is rewritten or half applied.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /**
     * @var list<array{table: string, column: string, references: string, key: string, name: string}>
     */
    private const array LINKS = [
        ['table' => 'offer_translations', 'column' => 'locale', 'references' => 'locales', 'key' => 'code', 'name' => 'fk_offer_translations_locale'],
        ['table' => 'installation_checklist_item_translations', 'column' => 'locale', 'references' => 'locales', 'key' => 'code', 'name' => 'fk_checklist_translations_locale'],
        ['table' => 'users', 'column' => 'preferred_locale', 'references' => 'locales', 'key' => 'code', 'name' => 'fk_users_preferred_locale'],
        ['table' => 'slugs', 'column' => 'page_id', 'references' => 'pages', 'key' => 'id', 'name' => 'fk_slugs_page'],
        ['table' => 'slugs', 'column' => 'post_id', 'references' => 'posts', 'key' => 'id', 'name' => 'fk_slugs_post'],
        ['table' => 'segment_rules', 'column' => 'currency_code', 'references' => 'currencies', 'key' => 'code', 'name' => 'fk_segment_rules_currency'],
        ['table' => 'measurement_reviews', 'column' => 'currency_code', 'references' => 'currencies', 'key' => 'code', 'name' => 'fk_measurement_reviews_currency'],
    ];

    public function up(): void
    {
        $orphans = [];

        foreach (self::LINKS as $link) {
            $count = DB::table($link['table'])
                ->whereNotNull($link['table'].'.'.$link['column'])
                ->whereNotExists(static fn ($query) => $query->selectRaw('1')->from($link['references'].' as target')->whereColumn('target.'.$link['key'], $link['table'].'.'.$link['column']))
                ->count();

            if ($count > 0) {
                $orphans[] = "{$link['table']}.{$link['column']}: {$count}";
            }
        }

        if ($orphans !== []) {
            throw new RuntimeException('Orphan rows block the foreign keys, fix them first: '.implode('; ', $orphans));
        }

        foreach (self::LINKS as $link) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::addForeignKey($link['table'], $link['column'], $link['references'], $link['key']);

                continue;
            }

            Schema::table($link['table'], static function (Blueprint $table) use ($link): void {
                $table->foreign($link['column'], $link['name'])->references($link['key'])->on($link['references'])->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::LINKS) as $link) {
            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::dropForeignKey($link['table'], $link['column'], $link['references']);

                continue;
            }

            // The key can be absent: a table a later migration dropped (the measurement review tables, Z101) comes back without it.
            if (! in_array($link['name'], array_column(Schema::getForeignKeys($link['table']), 'name'), true)) {
                continue;
            }

            Schema::table($link['table'], static function (Blueprint $table) use ($link): void {
                $table->dropForeign($link['name']);
            });
        }
    }
};
