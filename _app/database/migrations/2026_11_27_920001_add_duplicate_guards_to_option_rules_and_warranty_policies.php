<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The same option rule or warranty term can no longer be stored twice (ADR 0080).
 *
 * Both tables have nullable key parts, and a plain UNIQUE ignores rows containing NULL, so the keys are
 * functional (NULL becomes 0, a value no id or length ever takes). Exact duplicates that already exist are
 * collapsed first: for rules they are identical, for warranty terms WarrantySnapshot already lets the newest row win.
 */
return new class extends Migration
{
    private const array RULES_KEY = ['COALESCE(product_id, 0)', 'rule_kind', 'if_option_id', 'COALESCE(then_option_group_id, 0)', 'COALESCE(then_option_id, 0)', 'COALESCE(dimension_axis, \'\')', 'COALESCE(dimension_value_mm, 0)'];

    private const array WARRANTY_KEY = ['COALESCE(product_id, 0)', 'COALESCE(option_id, 0)', 'component_key'];

    public function up(): void
    {
        $this->collapseDuplicates('option_rules', self::RULES_KEY);
        $this->collapseDuplicates('warranty_policies', self::WARRANTY_KEY);

        $this->createFunctionalUnique('uq_option_rules_definition', 'option_rules', self::RULES_KEY);
        $this->createFunctionalUnique('uq_warranty_policies_component', 'warranty_policies', self::WARRANTY_KEY);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS uq_option_rules_definition');
            DB::statement('DROP INDEX IF EXISTS uq_warranty_policies_component');

            return;
        }

        DB::statement('DROP INDEX uq_option_rules_definition ON option_rules');
        DB::statement('DROP INDEX uq_warranty_policies_component ON warranty_policies');
    }

    /**
     * @param  list<string>  $key
     */
    private function collapseDuplicates(string $table, array $key): void
    {
        $columns = implode(', ', $key);

        DB::statement(
            "DELETE FROM {$table} WHERE id IN (SELECT id FROM (SELECT t.id FROM {$table} t JOIN (SELECT MAX(id) AS keep_id, {$this->aliased($key)} FROM {$table} GROUP BY {$columns} HAVING COUNT(*) > 1) d ON {$this->joinOn($key)} WHERE t.id <> d.keep_id) doomed)"
        );
    }

    /**
     * @param  list<string>  $key
     */
    private function aliased(array $key): string
    {
        return implode(', ', array_map(static fn (string $expression, int $i): string => "{$expression} AS k{$i}", $key, array_keys($key)));
    }

    /**
     * @param  list<string>  $key
     */
    private function joinOn(array $key): string
    {
        return implode(' AND ', array_map(
            static fn (string $expression, int $i): string => preg_replace('/\b(product_id|option_id|rule_kind|if_option_id|then_option_group_id|then_option_id|dimension_axis|dimension_value_mm|component_key)\b/', 't.$1', $expression)." = d.k{$i}",
            $key,
            array_keys($key),
        ));
    }

    /**
     * @param  list<string>  $key
     */
    private function createFunctionalUnique(string $name, string $table, array $key): void
    {
        $parts = DB::getDriverName() === 'sqlite'
            ? implode(', ', $key)
            : implode(', ', array_map(static fn (string $part): string => str_contains($part, '(') ? "({$part})" : $part, $key));

        DB::statement("CREATE UNIQUE INDEX {$name} ON {$table} ({$parts})");
    }
};
