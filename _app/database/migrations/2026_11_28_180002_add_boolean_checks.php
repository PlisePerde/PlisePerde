<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every boolean column holds only 0 or 1 on both engines (DBC-08). A row that already breaks the rule stops the migration with the
 * engine's own error (MySQL) or the rebuilder's count (SQLite); nothing is rewritten.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const array COLUMNS = [
        'banner_translations' => ['is_ready'],
        'banners' => ['is_active'],
        'category_filters' => ['is_open_by_default'],
        'customer_groups' => ['allows_quotes', 'is_active'],
        'districts' => ['is_active'],
        'holidays' => ['is_half_day', 'affects_production', 'affects_shipping', 'affects_installation'],
        'installation_checklist_items' => ['is_mandatory', 'is_active'],
        'installation_team_members' => ['is_lead'],
        'installation_teams' => ['is_active'],
        'legal_documents' => ['requires_order_acceptance'],
        'material_lots' => ['is_closed'],
        'materials' => ['has_lot_tracking', 'is_active'],
        'menu_items' => ['opens_new_tab'],
        'offers' => ['is_active'],
        'order_item_tax_lines' => ['inclusive_in_display_price'],
        'order_items' => ['is_withdrawal_exempt', 'price_includes_tax'],
        'order_shipping_tax_lines' => ['inclusive_in_display_price'],
        'orders' => ['prices_include_tax'],
        'page_translations' => ['is_ready'],
        'post_translations' => ['is_ready'],
        'posts' => ['is_cornerstone'],
        'product_question_votes' => ['is_helpful'],
        'promotion_codes' => ['is_active'],
        'promotion_targets' => ['is_excluded'],
        'promotions' => ['is_combinable', 'is_combinable_with_group_discount', 'includes_discounted_products', 'includes_services', 'members_only'],
        'provinces' => ['is_active'],
        'returns' => ['is_late', 'refund_outbound_shipping'],
        'goods_receipt_items' => ['is_fx_rate_stale'],
        'order_delivery_date_changes' => ['notify_customer'],
        'production_jobs' => ['is_priority', 'needs_replanning'],
        'production_quality_results' => ['is_passed'],
        'quality_checklist_items' => ['is_active'],
        'search_synonym_groups' => ['is_active'],
        'segments' => ['is_active'],
        'seo_metadata' => ['robots_index', 'robots_follow', 'robots_nosnippet', 'robots_noarchive', 'include_in_sitemap', 'markdown_mirror_enabled', 'include_in_llms_txt'],
        'settings' => ['locked'],
        'shipping_carrier_zones' => ['is_active'],
        'shipping_carriers' => ['is_active', 'supports_cod'],
        'supplier_materials' => ['is_preferred'],
        'suppliers' => ['is_active'],
        'users' => ['has_email_authentication'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $checks = [];

            foreach ($columns as $column) {
                $checks["ck_{$table}_{$column}_bool"] = "{$column} IN (0, 1)";
            }

            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::add($table, $checks);

                continue;
            }

            $clauses = array_map(static fn (string $name, string $expression): string => "ADD CONSTRAINT {$name} CHECK ({$expression})", array_keys($checks), $checks);
            DB::statement("ALTER TABLE {$table} ".implode(', ', $clauses));
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $names = array_map(static fn (string $column): string => "ck_{$table}_{$column}_bool", $columns);

            if (DB::getDriverName() === 'sqlite') {
                SqliteCheckRebuilder::drop($table, $names);

                continue;
            }

            DB::statement("ALTER TABLE {$table} ".implode(', ', array_map(static fn (string $name): string => "DROP CHECK {$name}", $names)));
        }
    }
};
