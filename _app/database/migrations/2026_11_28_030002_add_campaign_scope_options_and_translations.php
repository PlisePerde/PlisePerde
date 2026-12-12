<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The rest of a campaign's conditions and its customer-facing name (docs/04-database/schema/marketing.md §2):
 * - whether already discounted lines and service lines take part, and what an included discounted line is measured on (KMP-09, KMP-10);
 * - a members-only audience (spec 036);
 * - how a campaign reaches a cart in another currency: not at all (empty, the default), with amounts typed per currency
 *   (`promotion_amounts`) or by converting the base currency amounts with the exchange rate (KMP-05, SMK-14);
 * - the carriers a free shipping campaign is limited to (KMP-58);
 * - the title in every language (KMP-03), and each order line's share of every reduction (`order_item_discounts`, KMP-26, SMK-05).
 * Existing titles become the default language's translation. All changes are additive.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var array<string, string>
     */
    private const array CHECKS = [
        'ck_promotions_price_basis' => "price_basis IN ('list_price', 'discounted_price')",
        'ck_promotions_fx_mode' => "fixed_amount_fx_mode IS NULL OR fixed_amount_fx_mode IN ('explicit', 'convert_from_try')",
    ];

    private const string CARRIERS_CHECK = 'ck_promotions_free_shipping_carriers_json';

    private const int CARRIERS_BYTES = 65536;

    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->boolean('includes_discounted_products')->default(true);
            $table->string('price_basis', 32)->default('list_price');
            $table->boolean('includes_services')->default(false);
            $table->boolean('members_only')->default(false);
            $table->string('fixed_amount_fx_mode', 32)->nullable();
            $table->json('free_shipping_carriers')->nullable();
        });

        $this->addPromotionChecks();

        CheckedTable::create('promotion_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->string('locale', 10)->collation(DB::getDriverName() === 'mysql' ? 'utf8mb4_0900_bin' : 'utf8mb4_bin');
            $table->string('title', 150);
            $table->datetimes();

            $table->unique(['promotion_id', 'locale'], 'uq_promotion_translations_locale');
            $table->foreign('promotion_id', 'fk_promotion_translations_promotion')->references('id')->on('promotions')->cascadeOnDelete();
            $table->foreign('locale', 'fk_promotion_translations_locale')->references('code')->on('locales')->restrictOnDelete();
        });

        CheckedTable::create('promotion_amounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('promotion_id');
            $table->char('currency_code', 3)->collation(DB::getDriverName() === 'mysql' ? 'utf8mb4_0900_bin' : 'utf8mb4_bin');
            $table->bigInteger('amount_minor')->nullable();
            $table->bigInteger('min_subtotal_minor')->nullable();
            $table->bigInteger('max_subtotal_minor')->nullable();

            $table->unique(['promotion_id', 'currency_code'], 'uq_promotion_amounts_currency');
            $table->foreign('promotion_id', 'fk_promotion_amounts_promotion')->references('id')->on('promotions')->cascadeOnDelete();
            $table->foreign('currency_code', 'fk_promotion_amounts_currency')->references('code')->on('currencies')->restrictOnDelete();
        }, [
            'ck_promotion_amounts_amount' => 'amount_minor IS NULL OR amount_minor > 0',
            'ck_promotion_amounts_bounds' => '(min_subtotal_minor IS NULL OR min_subtotal_minor >= 0) AND (max_subtotal_minor IS NULL OR max_subtotal_minor >= 0)',
        ]);

        CheckedTable::create('order_item_discounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedBigInteger('promotion_id')->nullable();
            $table->unsignedBigInteger('offer_id')->nullable();
            $table->string('source', 32);
            $table->unsignedSmallInteger('sequence');
            $table->bigInteger('amount_minor');

            $table->unique(['order_item_id', 'sequence'], 'uq_oi_disc_sequence');
            $table->index('promotion_id', 'ix_oi_disc_promotion');
            $table->foreign(['order_id', 'order_item_id'], 'fk_oi_disc_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
            $table->foreign('promotion_id', 'fk_oi_disc_promotion')->references('id')->on('promotions')->restrictOnDelete();
            $table->foreign('offer_id', 'fk_oi_disc_offer')->references('id')->on('offers')->restrictOnDelete();
        }, [
            'ck_oi_disc_amount' => 'amount_minor > 0',
            'ck_oi_disc_source' => "source IN ('promotion', 'offer')",
            'ck_oi_disc_promotion' => "(source = 'promotion') = (promotion_id IS NOT NULL)",
            'ck_oi_disc_offer' => "(source = 'offer') = (offer_id IS NOT NULL)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_discounts');
        Schema::dropIfExists('promotion_amounts');
        Schema::dropIfExists('promotion_translations');

        $names = [...array_keys(self::CHECKS), self::CARRIERS_CHECK];

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('promotions', $names);
        } else {
            foreach ($names as $name) {
                DB::statement("ALTER TABLE promotions DROP CHECK {$name}");
            }
        }

        Schema::table('promotions', fn (Blueprint $table) => $table->dropColumn(['includes_discounted_products', 'price_basis', 'includes_services', 'members_only', 'fixed_amount_fx_mode', 'free_shipping_carriers']));
    }

    private function addPromotionChecks(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add('promotions', self::CHECKS + [self::CARRIERS_CHECK => 'free_shipping_carriers IS NULL OR (json_valid(free_shipping_carriers) AND length(CAST(free_shipping_carriers AS BLOB)) <= '.self::CARRIERS_BYTES.')']);

            return;
        }

        $carriersSize = DB::getDriverName() === 'mysql' ? 'JSON_STORAGE_SIZE(free_shipping_carriers)' : 'LENGTH(free_shipping_carriers)';

        foreach (self::CHECKS + [self::CARRIERS_CHECK => 'free_shipping_carriers IS NULL OR '.$carriersSize.' <= '.self::CARRIERS_BYTES] as $name => $expression) {
            DB::statement("ALTER TABLE promotions ADD CONSTRAINT {$name} CHECK ({$expression})");
        }
    }
};
