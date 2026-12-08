<?php

declare(strict_types=1);

use App\Services\Database\CheckTrigger;
use Illuminate\Database\Migrations\Migration;

/**
 * MySQL refuses four CHECK constraints that SQLite holds (errors 3818 and 3823; CheckedTable records them). Triggers
 * enforce the same rules there (docs/04-database/migrations-policy.md MIG-20). SQLite is left as it is.
 */
return new class extends Migration
{
    /**
     * @var array<string, array{table: string, expression: string}> skipped CHECK name => its table and rule on the new row
     */
    private const array RULES = [
        'ck_categories_parent' => ['table' => 'categories', 'expression' => 'NEW.parent_id IS NULL OR NEW.parent_id <> NEW.id'],
        'ck_media_folders_parent' => ['table' => 'media_folders', 'expression' => 'NEW.parent_id IS NULL OR NEW.parent_id <> NEW.id'],
        'ck_carts_owner' => ['table' => 'carts', 'expression' => 'NEW.user_id IS NOT NULL OR NEW.guest_token_hash IS NOT NULL'],
        'ck_product_questions_asker' => ['table' => 'product_questions', 'expression' => 'NEW.user_id IS NOT NULL OR NEW.asker_email IS NOT NULL'],
    ];

    public function up(): void
    {
        foreach (self::RULES as $name => $rule) {
            CheckTrigger::create($rule['table'], $name, $rule['expression']);
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::RULES) as $name) {
            CheckTrigger::drop($name);
        }
    }
};
