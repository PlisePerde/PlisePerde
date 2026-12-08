<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Laravel's `foreign()` on an existing SQLite table rebuilds it from columns, indexes and foreign keys only, so these tables lost their
 * CHECK constraints when 910001, 920002, 930701, 940005 and 996001 added a foreign key (MySQL kept them). The checks come back by
 * rebuilding each table once; rows, indexes and the autoincrement counter are kept, and the migration stops before changing anything
 * if a row already breaks a check. MySQL is unaffected, so nothing happens there. `down()` removes the checks again.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var array<string, array<string, string>> table => constraint name => expression (as written by the creating migrations)
     */
    private const array CHECKS = [
        'cart_items' => [
            'ck_cart_items_quantity' => 'quantity > 0',
            'ck_cart_items_size' => '(width_mm IS NULL) = (height_mm IS NULL)',
        ],
        'goods_receipt_items' => [
            'ck_gr_items_qty' => 'quantity > 0',
        ],
        'material_shortages' => [
            'ck_material_shortages_quantity' => 'quantity > 0',
            'ck_material_shortages_status' => "status IN ('open','covered','cancelled')",
        ],
        'offers' => [
            'ck_offers_kind' => "kind in ('cross_sell', 'upsell')",
            'ck_offers_placement' => "placement in ('product_page', 'cart', 'checkout', 'thank_you')",
            'ck_offers_trigger' => 'trigger_product_id is not null or trigger_category_id is not null',
        ],
        'promotions' => [
            'ck_promotions_kind' => "kind IN ('automatic','code')",
            'ck_promotions_type' => "discount_type IN ('percent','fixed_amount','free_shipping','buy_x_get_y')",
            'ck_promotions_percent' => "discount_type <> 'percent' OR (discount_bp BETWEEN 1 AND 10000) OR is_tiered = 1",
            'ck_promotions_fixed' => "discount_type <> 'fixed_amount' OR fixed_amount_minor > 0",
            'ck_promotions_buy_x' => "discount_type <> 'buy_x_get_y' OR (buy_quantity > 0 AND get_quantity > 0)",
            'ck_promotions_tier_basis' => "tier_basis IS NULL OR tier_basis IN ('quantity','amount')",
            'ck_promotions_window' => 'ends_at IS NULL OR starts_at IS NULL OR ends_at > starts_at',
            'ck_promotions_usage' => 'usage_limit IS NULL OR usage_count <= usage_limit',
            'ck_promotions_status' => "status IN ('draft','active','paused','ended')",
        ],
        'quote_items' => [
            'ck_quote_items_quantity' => 'quantity > 0',
            'ck_quote_items_price' => 'offered_unit_price_minor IS NULL OR offered_unit_price_minor >= 0',
        ],
        'quotes' => [
            'ck_quotes_status' => "status IN ('requested', 'quoted', 'accepted', 'rejected', 'expired', 'cancelled')",
            'ck_quotes_quoted_needs_validity' => "status <> 'quoted' OR valid_until IS NOT NULL",
            'ck_quotes_rejected_needs_note' => "status <> 'rejected' OR rejection_note IS NOT NULL",
        ],
        'service_requests' => [
            'ck_service_requests_status' => "status IN ('submitted','triaged','info_requested','remote_resolved','appointment_scheduled','part_shipped','resolved','declined','closed')",
            'ck_service_requests_result' => "warranty_result IN ('in_warranty','out_of_warranty','needs_inspection')",
            'ck_service_requests_fault' => "fault_type_key IN ('motor_not_working','remote_control','mechanism','fabric','installation','other')",
            'ck_service_requests_closed' => "(closed_at IS NOT NULL) = (status = 'closed')",
        ],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::CHECKS as $table => $checks) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            SqliteCheckRebuilder::add($table, $checks);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::CHECKS as $table => $checks) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            SqliteCheckRebuilder::drop($table, array_keys($checks));
        }
    }
};
