<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings the SQLite schema level with MySQL (RD-M-004/005/007/012, DB-01, ADR 0090). MySQL got these foreign keys from
 * 2026_11_27_960001, 520001, 210002 and the later link migrations; SQLite skipped them because `foreign()` there rebuilt the table
 * and dropped its CHECK constraints. `SqliteCheckRebuilder::addForeignKey` keeps every CHECK, index, trigger and row, so the
 * development engine now refuses the same orphans the live one does. MySQL is untouched. An orphan row stops the migration with a
 * foreign key violation before anything is dropped (the rebuild runs in one transaction).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /**
     * @var list<array{table: string, column: string, references: string, key: string, onDelete: 'restrict'|'set null'}>
     */
    public const array LINKS = [
        ['table' => 'carts', 'column' => 'promotion_code_id', 'references' => 'promotion_codes', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'carts', 'column' => 'quote_id', 'references' => 'quotes', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'inventory_movements', 'column' => 'goods_receipt_item_id', 'references' => 'goods_receipt_items', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'inventory_movements', 'column' => 'production_job_id', 'references' => 'production_jobs', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'inventory_movements', 'column' => 'return_item_id', 'references' => 'return_items', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'legal_document_versions', 'column' => 'edited_by_user_id', 'references' => 'users', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'legal_document_versions', 'column' => 'published_by_user_id', 'references' => 'users', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'material_lots', 'column' => 'supplier_id', 'references' => 'suppliers', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'message_logs', 'column' => 'automation_run_id', 'references' => 'automation_runs', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'order_items', 'column' => 'bill_of_materials_id', 'references' => 'bill_of_materials', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'order_legal_acceptances', 'column' => 'rendered_media_id', 'references' => 'media', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'orders', 'column' => 'quote_id', 'references' => 'quotes', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'price_change_items', 'column' => 'product_id', 'references' => 'products', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'price_history', 'column' => 'promotion_id', 'references' => 'promotions', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'privacy_requests', 'column' => 'export_media_id', 'references' => 'media', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'production_jobs', 'column' => 'bill_of_materials_id', 'references' => 'bill_of_materials', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'reconciliation_findings', 'column' => 'order_id', 'references' => 'orders', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'refunds', 'column' => 'manual_proof_media_id', 'references' => 'media', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'refunds', 'column' => 'return_id', 'references' => 'returns', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'returns', 'column' => 'exchange_order_id', 'references' => 'orders', 'key' => 'id', 'onDelete' => 'restrict'],
        ['table' => 'shipments', 'column' => 'label_media_id', 'references' => 'media', 'key' => 'id', 'onDelete' => 'set null'],
        ['table' => 'users', 'column' => 'country_code', 'references' => 'countries', 'key' => 'code', 'onDelete' => 'restrict'],
        ['table' => 'users', 'column' => 'customer_group_id', 'references' => 'customer_groups', 'key' => 'id', 'onDelete' => 'restrict'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (self::LINKS as $link) {
            SqliteCheckRebuilder::addForeignKey($link['table'], $link['column'], $link['references'], $link['key'], $link['onDelete']);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        foreach (array_reverse(self::LINKS) as $link) {
            SqliteCheckRebuilder::dropForeignKey($link['table'], $link['column'], $link['references']);
        }
    }
};
