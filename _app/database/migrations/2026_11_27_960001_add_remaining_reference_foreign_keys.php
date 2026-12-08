<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign keys the first migrations promised "with the later table" and never added (DB-01, ADR 0090). Additive; no row is changed.
 * MySQL only: on SQLite adding a foreign key rebuilds the table and drops its CHECK constraints (MIG-08), so there the services and
 * the CHECKs stay the guard, exactly as for 2026_11_25_210002_add_recipe_foreign_keys. Before anything is altered every link is
 * scanned for orphan rows and the migration stops with their count, so nothing is half applied.
 */
return new class extends Migration
{
    /**
     * @var list<array{table: string, column: string, references: string, onDelete: 'restrict'|'null'}>
     */
    private const array LINKS = [
        ['table' => 'inventory_movements', 'column' => 'goods_receipt_item_id', 'references' => 'goods_receipt_items', 'onDelete' => 'restrict'],
        ['table' => 'inventory_movements', 'column' => 'return_item_id', 'references' => 'return_items', 'onDelete' => 'restrict'],
        ['table' => 'inventory_movements', 'column' => 'production_job_id', 'references' => 'production_jobs', 'onDelete' => 'restrict'],
        ['table' => 'carts', 'column' => 'promotion_code_id', 'references' => 'promotion_codes', 'onDelete' => 'null'],
        ['table' => 'orders', 'column' => 'quote_id', 'references' => 'quotes', 'onDelete' => 'restrict'],
        ['table' => 'returns', 'column' => 'exchange_order_id', 'references' => 'orders', 'onDelete' => 'restrict'],
        ['table' => 'refunds', 'column' => 'return_id', 'references' => 'returns', 'onDelete' => 'restrict'],
        ['table' => 'refunds', 'column' => 'manual_proof_media_id', 'references' => 'media', 'onDelete' => 'null'],
        ['table' => 'shipments', 'column' => 'label_media_id', 'references' => 'media', 'onDelete' => 'null'],
        ['table' => 'order_legal_acceptances', 'column' => 'rendered_media_id', 'references' => 'media', 'onDelete' => 'null'],
        ['table' => 'privacy_requests', 'column' => 'export_media_id', 'references' => 'media', 'onDelete' => 'null'],
        ['table' => 'material_lots', 'column' => 'supplier_id', 'references' => 'suppliers', 'onDelete' => 'restrict'],
        ['table' => 'price_history', 'column' => 'promotion_id', 'references' => 'promotions', 'onDelete' => 'restrict'],
        ['table' => 'price_change_items', 'column' => 'product_id', 'references' => 'products', 'onDelete' => 'restrict'],
        ['table' => 'production_jobs', 'column' => 'bill_of_materials_id', 'references' => 'bill_of_materials', 'onDelete' => 'restrict'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        $orphans = [];

        foreach ($this->links() as $link) {
            $count = DB::table($link['table'])
                ->leftJoin($link['references'].' as target', 'target.id', '=', $link['table'].'.'.$link['column'])
                ->whereNotNull($link['table'].'.'.$link['column'])
                ->whereNull('target.id')
                ->count();

            if ($count > 0) {
                $orphans[] = "{$link['table']}.{$link['column']}: {$count}";
            }
        }

        if ($orphans !== []) {
            throw new RuntimeException('Orphan rows block the foreign keys, fix them first: '.implode('; ', $orphans));
        }

        foreach ($this->links() as $link) {
            Schema::table($link['table'], function (Blueprint $table) use ($link): void {
                $definition = $table->foreign($link['column'], $this->name($link))->references('id')->on($link['references']);
                $link['onDelete'] === 'null' ? $definition->nullOnDelete() : $definition->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (array_reverse($this->links()) as $link) {
            Schema::table($link['table'], function (Blueprint $table) use ($link): void {
                $table->dropForeign($this->name($link));
            });
        }
    }

    /**
     * The links whose column still exists: the quote module (ADR-0713) took `orders.quote_id` away after this migration ran.
     *
     * @return list<array{table: string, column: string, references: string, onDelete: 'restrict'|'null'}>
     */
    private function links(): array
    {
        return array_values(array_filter(self::LINKS, static fn (array $link): bool => Schema::hasColumn($link['table'], $link['column'])));
    }

    /**
     * @param  array{table: string, column: string, references: string, onDelete: string}  $link
     */
    private function name(array $link): string
    {
        return 'fk_'.$link['table'].'_'.preg_replace('/_id$/', '', $link['column']);
    }
};
