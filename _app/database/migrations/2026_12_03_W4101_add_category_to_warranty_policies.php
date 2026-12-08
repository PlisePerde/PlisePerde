<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A warranty term can be defined once for a whole category (R-02, ADR-0620): a product that has no term of its own for a
 * component, and no option term, falls back to the term of its categories. Additive: a nullable `category_id`; a category term
 * carries neither a product nor an option, and a category has one term per component.
 * docs/04-database/schema/cart-orders.md (warranty_policies).
 */
return new class extends Migration
{
    /** The SQLite rebuilds switch foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string FOREIGN_KEY = 'fk_warranty_policies_category';

    private const string UNIQUE = 'uq_warranty_policies_component';

    private const string TARGET_OLD = 'product_id IS NOT NULL OR option_id IS NOT NULL';

    private const string TARGET_NEW = 'product_id IS NOT NULL OR option_id IS NOT NULL OR category_id IS NOT NULL';

    private const string CATEGORY_ONLY = 'category_id IS NULL OR (product_id IS NULL AND option_id IS NULL)';

    public function up(): void
    {
        Schema::table('warranty_policies', static function (Blueprint $table): void {
            $table->unsignedBigInteger('category_id')->nullable()->after('option_id');
        });

        $sqlite = DB::getDriverName() === 'sqlite';

        if ($sqlite) {
            SqliteCheckRebuilder::addForeignKey('warranty_policies', 'category_id', 'categories');
            SqliteCheckRebuilder::drop('warranty_policies', ['ck_warranty_policies_target']);
            SqliteCheckRebuilder::add('warranty_policies', ['ck_warranty_policies_target' => self::TARGET_NEW, 'ck_warranty_policies_category_only' => self::CATEGORY_ONLY]);
            DB::statement('DROP INDEX IF EXISTS '.self::UNIQUE);
            DB::statement('CREATE UNIQUE INDEX '.self::UNIQUE.' ON warranty_policies (COALESCE(product_id, 0), COALESCE(option_id, 0), COALESCE(category_id, 0), component_key)');

            return;
        }

        Schema::table('warranty_policies', static function (Blueprint $table): void {
            $table->foreign('category_id', self::FOREIGN_KEY)->references('id')->on('categories')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE warranty_policies DROP CHECK ck_warranty_policies_target');
        DB::statement('ALTER TABLE warranty_policies ADD CONSTRAINT ck_warranty_policies_target CHECK ('.self::TARGET_NEW.')');
        DB::statement('ALTER TABLE warranty_policies ADD CONSTRAINT ck_warranty_policies_category_only CHECK ('.self::CATEGORY_ONLY.')');
        DB::statement('DROP INDEX '.self::UNIQUE.' ON warranty_policies');
        DB::statement('CREATE UNIQUE INDEX '.self::UNIQUE.' ON warranty_policies ((COALESCE(product_id, 0)), (COALESCE(option_id, 0)), (COALESCE(category_id, 0)), component_key)');
    }

    public function down(): void
    {
        // A category term has no place in the old shape, and a rollback never deletes a term on its own.
        if (DB::table('warranty_policies')->whereNotNull('category_id')->exists()) {
            throw new RuntimeException('Category warranty terms exist; move or remove them before this rollback.');
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::statement('DROP INDEX IF EXISTS '.self::UNIQUE);
            SqliteCheckRebuilder::drop('warranty_policies', ['ck_warranty_policies_target', 'ck_warranty_policies_category_only']);
            SqliteCheckRebuilder::add('warranty_policies', ['ck_warranty_policies_target' => self::TARGET_OLD]);
            SqliteCheckRebuilder::dropForeignKey('warranty_policies', 'category_id', 'categories');
            Schema::table('warranty_policies', static fn (Blueprint $table) => $table->dropColumn('category_id'));
            DB::statement('CREATE UNIQUE INDEX '.self::UNIQUE.' ON warranty_policies (COALESCE(product_id, 0), COALESCE(option_id, 0), component_key)');

            return;
        }

        DB::statement('DROP INDEX '.self::UNIQUE.' ON warranty_policies');
        DB::statement('ALTER TABLE warranty_policies DROP CHECK ck_warranty_policies_category_only');
        DB::statement('ALTER TABLE warranty_policies DROP CHECK ck_warranty_policies_target');
        DB::statement('ALTER TABLE warranty_policies ADD CONSTRAINT ck_warranty_policies_target CHECK ('.self::TARGET_OLD.')');
        Schema::table('warranty_policies', static function (Blueprint $table): void {
            $table->dropForeign(self::FOREIGN_KEY);
            $table->dropColumn('category_id');
        });
        DB::statement('CREATE UNIQUE INDEX '.self::UNIQUE.' ON warranty_policies ((COALESCE(product_id, 0)), (COALESCE(option_id, 0)), component_key)');
    }
};
