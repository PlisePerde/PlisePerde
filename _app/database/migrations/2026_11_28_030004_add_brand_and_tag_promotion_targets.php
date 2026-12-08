<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brand and tag targets (KMP-08, docs/04-database/schema/marketing.md §2): a promotion may include or exclude every product of a
 * brand (`products.brand`) or with a tag (`product_tags.tag`). Additive: existing rows keep their kind; the arc CHECK is widened.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const string CHECK = 'ck_promotion_targets_arc';

    private const string NO_NEW = 'brand is null and tag is null';

    private const string ARC_OLD = "(target_kind = 'product' and product_id is not null and category_id is null and variant_id is null)"
        ." or (target_kind = 'category' and category_id is not null and product_id is null and variant_id is null)"
        ." or (target_kind = 'variant' and variant_id is not null and product_id is null and category_id is null)";

    private const string ARC_NEW = "(target_kind = 'product' and product_id is not null and category_id is null and variant_id is null and ".self::NO_NEW.')'
        ." or (target_kind = 'category' and category_id is not null and product_id is null and variant_id is null and ".self::NO_NEW.')'
        ." or (target_kind = 'variant' and variant_id is not null and product_id is null and category_id is null and ".self::NO_NEW.')'
        ." or (target_kind = 'brand' and brand is not null and tag is null and product_id is null and category_id is null and variant_id is null)"
        ." or (target_kind = 'tag' and tag is not null and brand is null and product_id is null and category_id is null and variant_id is null)";

    public function up(): void
    {
        Schema::table('promotion_targets', function (Blueprint $table): void {
            $table->string('brand', 100)->nullable();
            $table->string('tag', 50)->nullable();
        });

        $this->replaceArc(self::ARC_NEW);
    }

    public function down(): void
    {
        // Brand and tag rows must be gone first: the old check refuses them, and a migration never deletes rows itself.
        $this->replaceArc(self::ARC_OLD);
        Schema::table('promotion_targets', fn (Blueprint $table) => $table->dropColumn(['brand', 'tag']));
    }

    private function replaceArc(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('promotion_targets', [self::CHECK]);
            SqliteCheckRebuilder::add('promotion_targets', [self::CHECK => $expression]);

            return;
        }

        DB::statement('ALTER TABLE promotion_targets DROP CHECK '.self::CHECK);
        DB::statement('ALTER TABLE promotion_targets ADD CONSTRAINT '.self::CHECK." CHECK ({$expression})");
    }
};
