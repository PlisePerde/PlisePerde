<?php

declare(strict_types=1);

use App\Services\Database\ColumnDefault;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Key columns (codes, hashes, tokens, statuses, kinds, phone numbers, provider identifiers, folded names) compare byte by byte on
 * both engines (DBC-21, DBC-22, MIG-07). SQLite already compares binary; MySQL gets `utf8mb4_0900_bin`. Values do not change and
 * a binary comparison is stricter than the old accent-insensitive one, so no unique index can start to collide. Free text, mail
 * addresses shown to people, MIME types and polymorphic class names keep the default collation.
 */
return new class extends Migration
{
    private const string COLLATION = 'utf8mb4_0900_bin';

    private const array COLUMNS = [
        'abandoned_checkouts' => ['contact_phone', 'recovery_token_hash', 'status'],
        'ai_generations' => ['content_type', 'status', 'provider'],
        'appointment_status_history' => ['actor_type', 'from_status', 'to_status'],
        'appointments' => ['contact_phone', 'kind', 'locale', 'status'],
        'automation_runs' => ['automation_key', 'channel', 'dedupe_key', 'skip_reason', 'status', 'subject_key'],
        'back_in_stock_subscriptions' => ['active_key', 'cancel_token_hash', 'channel', 'closed_reason', 'confirm_token_hash', 'locale', 'recipient_key', 'status'],
        'bank_transfer_payments' => ['status'],
        'banners' => ['placement_key'],
        'bill_of_materials' => ['status'],
        'bom_lines' => ['kind', 'output_key'],
        'carts' => ['status'],
        'categories' => ['status'],
        'category_filters' => ['filter_key'],
        'consents' => ['channel', 'iys_sync_status', 'recipient_key', 'source_ip_hash'],
        'countries' => ['address_format_key', 'phone_country_code'],
        'customer_addresses' => ['customer_type', 'default_billing_key', 'default_shipping_key', 'phone'],
        'customer_group_discounts' => ['scope_key'],
        'customer_group_prices' => ['scope_key'],
        'dealer_applications' => ['locale', 'phone', 'status'],
        'districts' => ['name_folded', 'official_code'],
        'fx_rates' => ['rate_kind'],
        'goods_receipt_items' => ['fx_pivot_currency', 'fx_rate_kind'],
        'holidays' => ['kind'],
        'indexnow_urls' => ['last_status', 'pending_key'],
        'installation_checklist_item_translations' => ['locale'],
        'installation_checklist_items' => ['product_type_key'],
        'inventory_movements' => ['reason'],
        'invoices' => ['document_type', 'kind', 'provider_document_id', 'status', 'provider', 'provider_scope'],
        'iys_sync_jobs' => ['last_error_code', 'status'],
        'legal_document_versions' => ['status'],
        'material_shortages' => ['status'],
        'materials' => ['kind'],
        'measurement_reviews' => ['refund_public_id', 'status', 'balance_state'],
        'menu_items' => ['icon_key', 'link_kind', 'route_key'],
        'menus' => ['location_key'],
        'merchant_offer_hashes' => ['content_hash', 'feed_key'],
        'message_logs' => ['channel', 'error_code', 'locale', 'provider_message_id', 'recipient_key', 'status', 'template_key', 'provider', 'purpose'],
        'offers' => ['kind'],
        'option_rules' => ['rule_kind'],
        'options' => ['light_transmission_key', 'price_adjustment_kind'],
        'order_addresses' => ['customer_type', 'kind', 'phone'],
        'order_buyer_keys' => ['key_hash', 'kind'],
        'order_cancellation_requests' => ['channel'],
        'order_contacts' => ['phone'],
        'order_item_tax_lines' => ['jurisdiction_key', 'tax_code'],
        'order_items' => ['item_kind'],
        'order_legal_acceptances' => ['accepted_user_agent_hash', 'rendered_pdf_hash'],
        'order_shipping_tax_lines' => ['jurisdiction_key', 'tax_code'],
        'order_status_history' => ['actor_type', 'from_status', 'reason_code', 'to_status'],
        'orders' => ['carrier_code', 'fx_rate_kind', 'shipping_service_code', 'status'],
        'otp_codes' => ['channel', 'requested_ip_hash'],
        'outbox_messages' => ['lease_token'],
        'pages' => ['home_key', 'kind', 'status', 'template_key'],
        'payment_attempts' => ['failure_code', 'failure_message_key', 'status', 'provider'],
        'payment_operations' => ['kind', 'last_error_code', 'lease_token', 'status'],
        'payment_provider_effects' => ['effect_kind', 'provider'],
        'payment_webhook_events' => ['event_type', 'provider_object_id', 'status', 'provider'],
        'posts' => ['status'],
        'price_change_batches' => ['status'],
        'price_change_items' => ['target_type'],
        'price_matrices' => ['status'],
        'privacy_requests' => ['contact_locale', 'kind', 'status'],
        'product_question_votes' => ['voter_key'],
        'product_questions' => ['status'],
        'product_translations' => ['name_folded'],
        'product_variants' => ['status'],
        'production_capacities' => ['capacity_key'],
        'production_job_events' => ['from_status', 'to_status'],
        'production_jobs' => ['status'],
        'products' => ['status', 'type'],
        'project_requests' => ['locale', 'phone', 'project_type_key', 'status'],
        'promotion_codes' => ['batch_key'],
        'promotion_eligibilities' => ['channel_key', 'eligibility_key', 'eligibility_kind'],
        'promotion_targets' => ['target_key', 'target_kind'],
        'promotions' => ['discount_type', 'kind', 'status'],
        'provinces' => ['name_folded', 'official_code'],
        'purchase_orders' => ['status'],
        'quote_items' => ['configuration_hash'],
        'quotes' => ['status'],
        'redirects' => ['reason'],
        'refunds' => ['reason_code'],
        'returns' => ['reason_code', 'return_shipping_code', 'status'],
        'reviews' => ['reject_reason', 'status'],
        'segment_rules' => ['currency_code'],
        'segments' => ['code_key'],
        'seo_metadata' => ['route_key'],
        'service_requests' => ['contact_phone', 'fault_type_key', 'status'],
        'shipments' => ['carrier_code', 'status', 'tracking_event_key'],
        'shipping_carriers' => ['code_key'],
        'stock_alerts' => ['status'],
        'store_reviews' => ['status'],
        'supplier_materials' => ['supplier_sku'],
        'suppliers' => ['phone'],
        'suppression_list' => ['address_key', 'channel', 'reason'],
        'user_legal_acceptances' => ['accepted_ip_hash', 'accepted_user_agent_hash'],
        'users' => ['preferred_locale', 'status'],
        'web_vitals_samples' => ['page_type'],
        'webhook_events' => ['event_type', 'status'],
        'whatsapp_template_approvals' => ['locale', 'status', 'template_key'],
        'zone_tax_rules' => ['tax_code'],
    ];

    public function up(): void
    {
        $this->align(self::COLLATION);
    }

    /**
     * Back to the connection's default collation. No value changes; where a looser comparison would merge two stored keys, MySQL
     * refuses the unique index and the rollback stops instead of losing a row (MIG-18).
     */
    public function down(): void
    {
        $this->align((string) config('database.connections.'.DB::connection()->getName().'.collation'));
    }

    private function align(string $collation): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // A string foreign key refuses a collation change while checks are on; both sides of every listed pair change together.
        DB::statement('SET SESSION foreign_key_checks = 0');

        try {
            foreach (self::COLUMNS as $table => $columns) {
                $changes = array_filter(array_map(fn (string $column): ?string => $this->modification($table, $column, $collation), $columns));

                if ($changes !== []) {
                    DB::statement("ALTER TABLE `{$table}` ".implode(', ', $changes));
                }
            }
        } finally {
            DB::statement('SET SESSION foreign_key_checks = 1');
        }
    }

    /**
     * The MODIFY clause that keeps the column's type, null rule, default and generation expression and changes only the collation.
     */
    private function modification(string $table, string $column, string $collation): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS type, IS_NULLABLE AS nullable, COLUMN_DEFAULT AS fallback, COLLATION_NAME AS collation_name, EXTRA AS extra, GENERATION_EXPRESSION AS expression FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column],
        );

        if ($row === null) {
            throw new RuntimeException("{$table}.{$column} does not exist.");
        }

        if ($row->collation_name === $collation) {
            return null;
        }

        $definition = "MODIFY `{$column}` {$row->type} CHARACTER SET utf8mb4 COLLATE {$collation}";

        if (str_contains((string) $row->extra, 'GENERATED')) {
            $kind = str_contains((string) $row->extra, 'STORED') ? 'STORED' : 'VIRTUAL';

            return "{$definition} GENERATED ALWAYS AS (".stripslashes((string) $row->expression).") {$kind}";
        }

        $definition .= $row->nullable === 'YES' ? ' NULL' : ' NOT NULL';

        $definition .= ColumnDefault::clause($row->fallback === null ? null : (string) $row->fallback);

        return $definition;
    }
};
