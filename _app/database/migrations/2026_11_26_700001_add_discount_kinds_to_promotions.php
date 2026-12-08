<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tiered percent, free shipping and buy-X-get-Y promotions (KMP-02, docs/04-database/schema/marketing.md). The type and
 * percent CHECKs widen, which MySQL does with DROP CHECK / ADD CONSTRAINT; SQLite cannot alter a CHECK, so the table is rebuilt.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var list<string>
     */
    private const array ADDED_COLUMNS = ['is_tiered', 'tier_basis', 'buy_quantity', 'get_quantity', 'get_discount_bp', 'min_quantity'];

    /**
     * CHECKs this migration widens (type, percent) or introduces (buy_x, tier_basis).
     *
     * @var list<string>
     */
    private const array WIDENED_CHECKS = ['ck_promotions_type', 'ck_promotions_percent', 'ck_promotions_buy_x', 'ck_promotions_tier_basis'];

    /**
     * @var array<string, string>
     */
    private const array ORIGINAL_CHECKS = [
        'ck_promotions_type' => "discount_type IN ('percent','fixed_amount')",
        'ck_promotions_percent' => "discount_type <> 'percent' OR (discount_bp BETWEEN 1 AND 10000)",
    ];

    /**
     * @var array<string, string>
     */
    private const array CHECKS = [
        'ck_promotions_kind' => "kind IN ('automatic','code')",
        'ck_promotions_type' => "discount_type IN ('percent','fixed_amount','free_shipping','buy_x_get_y')",
        'ck_promotions_percent' => "discount_type <> 'percent' OR (discount_bp BETWEEN 1 AND 10000) OR is_tiered = 1",
        'ck_promotions_fixed' => "discount_type <> 'fixed_amount' OR fixed_amount_minor > 0",
        'ck_promotions_buy_x' => "discount_type <> 'buy_x_get_y' OR (buy_quantity > 0 AND get_quantity > 0)",
        'ck_promotions_tier_basis' => "tier_basis IS NULL OR tier_basis IN ('quantity','amount')",
        'ck_promotions_window' => 'ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at',
        'ck_promotions_usage' => 'usage_limit IS NULL OR usage_count <= usage_limit',
        'ck_promotions_status' => "status IN ('draft','active','paused','ended')",
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildOnSqlite();
        } else {
            $this->alterOnMysql();
        }

        CheckedTable::create('promotion_tiers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->bigInteger('threshold_value');
            $table->unsignedInteger('discount_bp');

            $table->unique(['promotion_id', 'threshold_value'], 'uq_promotion_tiers_threshold');
            $table->foreign('promotion_id', 'fk_promotion_tiers_promotion')->references('id')->on('promotions')->cascadeOnDelete();
        }, [
            'ck_promotion_tiers_bp' => 'discount_bp BETWEEN 1 AND 10000',
        ]);
    }

    /**
     * Full reversal: tiers, the added columns and the widened CHECKs go; the original CHECKs return. Rows that only the
     * new kinds can describe would violate them, so the rollback stops instead of deleting or rewriting promotions.
     */
    public function down(): void
    {
        $incompatible = DB::table('promotions')
            ->where(fn ($query) => $query->whereNotIn('discount_type', ['percent', 'fixed_amount'])->orWhere('is_tiered', true))
            ->exists();

        if ($incompatible) {
            throw new RuntimeException('Promotions that use tiers, free shipping or buy-X-get-Y exist; remove or convert them before rolling back.');
        }

        Schema::dropIfExists('promotion_tiers');

        if (DB::getDriverName() === 'sqlite') {
            $this->restoreOnSqlite();
        } else {
            $this->restoreOnMysql();
        }
    }

    private function restoreOnMysql(): void
    {
        foreach (self::WIDENED_CHECKS as $name) {
            DB::statement("ALTER TABLE promotions DROP CHECK {$name}");
        }

        Schema::table('promotions', fn (Blueprint $table) => $table->dropColumn(self::ADDED_COLUMNS));

        foreach (self::ORIGINAL_CHECKS as $name => $expression) {
            DB::statement("ALTER TABLE promotions ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }

    private function restoreOnSqlite(): void
    {
        $this->rebuildTable(withAddedColumns: false);
    }

    private function alterOnMysql(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $this->addColumns($table);
        });

        foreach (['ck_promotions_type', 'ck_promotions_percent'] as $name) {
            DB::statement("ALTER TABLE promotions DROP CHECK {$name}");
        }

        foreach (['ck_promotions_type', 'ck_promotions_percent', 'ck_promotions_buy_x', 'ck_promotions_tier_basis'] as $name) {
            DB::statement('ALTER TABLE promotions ADD CONSTRAINT '.$name.' CHECK ('.self::CHECKS[$name].')');
        }
    }

    private function rebuildOnSqlite(): void
    {
        $this->rebuildTable(withAddedColumns: true);
    }

    private function rebuildTable(bool $withAddedColumns): void
    {
        Schema::disableForeignKeyConstraints();
        DB::statement('CREATE TABLE promotions_copy AS SELECT * FROM promotions');
        Schema::drop('promotions');

        $checks = self::CHECKS;

        if (! $withAddedColumns) {
            $checks = array_merge(array_diff_key($checks, array_flip(self::WIDENED_CHECKS)), self::ORIGINAL_CHECKS);
        }

        CheckedTable::create('promotions', function (Blueprint $table) use ($withAddedColumns): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('kind', 32)->default('code');
            $table->string('title', 150)->nullable();
            $table->string('discount_type', 32);
            $table->unsignedInteger('discount_bp')->nullable();
            $table->bigInteger('fixed_amount_minor')->nullable();
            $table->bigInteger('min_subtotal_minor')->nullable();
            $table->boolean('is_combinable')->default(false);
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_customer_limit')->nullable();
            $table->unsignedInteger('usage_count')->default(0);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 32)->default('draft');
            $table->unsignedInteger('version')->default(1);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            if ($withAddedColumns) {
                $this->addColumns($table);
            }

            $table->unique('public_id', 'uq_promotions_public_id');
        }, $checks);

        $columns = implode(', ', array_intersect(Schema::getColumnListing('promotions'), Schema::getColumnListing('promotions_copy')));
        DB::statement("INSERT INTO promotions ({$columns}) SELECT {$columns} FROM promotions_copy");
        Schema::drop('promotions_copy');
        Schema::enableForeignKeyConstraints();
    }

    private function addColumns(Blueprint $table): void
    {
        $table->boolean('is_tiered')->default(false);
        $table->string('tier_basis', 32)->nullable();
        $table->unsignedSmallInteger('buy_quantity')->nullable();
        $table->unsignedSmallInteger('get_quantity')->nullable();
        $table->unsignedInteger('get_discount_bp')->nullable();
        $table->unsignedInteger('min_quantity')->nullable();
    }
};
