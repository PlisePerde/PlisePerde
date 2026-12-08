<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The quote module is removed for good (ADR-0713): the `quotes`, `quote_items` and `quote_revisions` tables, the `quote_id` link on
 * carts and orders, the agreed unit price of a cart line, the group's quote right and the `quote` / `admin_quick` order sources.
 * Orders of the removed sources, the stored quote documents and the 410 answer are handled by the data step
 * `2026_12_08_Q000_delete_quote_data.php`, which runs first. Back up the database first: down() brings the empty structure back so
 * the migration chain rolls back on a development database, but deleted quotes are gone.
 *
 * Contract step: 2026_11_29_160001_create_quote_revisions_table.php
 */
return new class extends Migration
{
    /** The SQLite rebuilds switch foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    /** @var list<string> the migrations that created the quote structure, in order */
    private const array QUOTE_MIGRATIONS = [
        '2026_11_25_520001_create_quote_tables',
        '2026_11_27_986101_add_reminded_at_to_quotes',
        '2026_11_29_160001_create_quote_revisions_table',
    ];

    public function up(): void
    {
        $this->dropLinks();
        $this->dropColumns();
        $this->narrowChecks();

        Schema::dropIfExists('quote_revisions');
        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
    }

    public function down(): void
    {
        $this->dropChecks('orders', ['ck_orders_source']);
        $this->dropChecks('generated_documents', ['ck_generated_documents_type', 'ck_generated_documents_subject']);
        $this->dropChecks('cart_items', ['ck_cart_items_minor_amounts']);

        // The original migrations bring back the quote tables, `carts.quote_id` and `cart_items.fixed_unit_net_minor`.
        foreach (self::QUOTE_MIGRATIONS as $file) {
            (require database_path('migrations/'.$file.'.php'))->up();
        }

        Schema::table('orders', static fn (Blueprint $table) => $table->unsignedBigInteger('quote_id')->nullable());
        Schema::table('customer_groups', static fn (Blueprint $table) => $table->boolean('allows_quotes')->default(false));

        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::addForeignKey('orders', 'quote_id', 'quotes');
        } else {
            Schema::table('orders', static fn (Blueprint $table) => $table->foreign('quote_id', 'fk_orders_quote')->references('id')->on('quotes')->restrictOnDelete());
        }

        $this->addChecks('orders', ['ck_orders_source' => "source IN ('storefront','admin_quick','quote','exchange')"]);
        $this->addChecks('generated_documents', [
            'ck_generated_documents_type' => "type IN ('order_confirmation','warranty_certificate','delivery_receipt','quote')",
            'ck_generated_documents_subject' => "documentable_type IN ('order','appointment','quote')",
        ]);
        // The integer check exists on SQLite only (180003): MySQL has no typeof() and the BIGINT column cannot hold a fraction anyway.
        $this->addChecks('cart_items', (DB::getDriverName() === 'sqlite' ? [
            'ck_cart_items_fixed_unit_net_minor_int' => "fixed_unit_net_minor IS NULL OR typeof(fixed_unit_net_minor) = 'integer'",
        ] : []) + [
            'ck_cart_items_minor_amounts' => '(quoted_unit_price_minor IS NULL OR quoted_unit_price_minor >= 0) AND (quoted_entered_unit_minor IS NULL OR quoted_entered_unit_minor >= 0) AND (fixed_unit_net_minor IS NULL OR fixed_unit_net_minor >= 0) AND (previous_unit_price_minor IS NULL OR previous_unit_price_minor >= 0)',
        ]);
        $this->addChecks('customer_groups', ['ck_customer_groups_allows_quotes_bool' => 'allows_quotes IN (0, 1)']);
    }

    private function dropLinks(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::dropForeignKey('orders', 'quote_id', 'quotes');
            SqliteCheckRebuilder::dropForeignKey('carts', 'quote_id', 'quotes');
        } else {
            foreach (['orders', 'carts'] as $table) {
                $this->dropMysqlForeignKeysTo($table, 'quotes');
            }
        }

        Schema::table('carts', static fn (Blueprint $table) => $table->dropUnique('uq_carts_quote'));
    }

    private function dropMysqlForeignKeysTo(string $table, string $referenced): void
    {
        $names = DB::table('information_schema.KEY_COLUMN_USAGE')->where('TABLE_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->where('REFERENCED_TABLE_NAME', $referenced)->pluck('CONSTRAINT_NAME');

        foreach ($names as $name) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
        }
    }

    private function dropColumns(): void
    {
        $this->dropChecks('cart_items', ['ck_cart_items_fixed_unit_net_minor_int', 'ck_cart_items_minor_amounts']);
        $this->dropChecks('customer_groups', ['ck_customer_groups_allows_quotes_bool']);

        Schema::table('carts', static fn (Blueprint $table) => $table->dropColumn('quote_id'));
        Schema::table('orders', static fn (Blueprint $table) => $table->dropColumn('quote_id'));
        Schema::table('cart_items', static fn (Blueprint $table) => $table->dropColumn('fixed_unit_net_minor'));
        Schema::table('customer_groups', static fn (Blueprint $table) => $table->dropColumn('allows_quotes'));
    }

    private function narrowChecks(): void
    {
        $this->dropChecks('orders', ['ck_orders_source']);
        $this->dropChecks('generated_documents', ['ck_generated_documents_type', 'ck_generated_documents_subject']);

        $this->addChecks('cart_items', [
            'ck_cart_items_minor_amounts' => '(quoted_unit_price_minor IS NULL OR quoted_unit_price_minor >= 0) AND (quoted_entered_unit_minor IS NULL OR quoted_entered_unit_minor >= 0) AND (previous_unit_price_minor IS NULL OR previous_unit_price_minor >= 0)',
        ]);
        $this->addChecks('orders', ['ck_orders_source' => "source IN ('storefront','exchange')"]);
        $this->addChecks('generated_documents', [
            'ck_generated_documents_type' => "type IN ('order_confirmation','warranty_certificate','delivery_receipt')",
            'ck_generated_documents_subject' => "documentable_type IN ('order','appointment')",
        ]);
    }

    /**
     * @param  list<string>  $names
     */
    private function dropChecks(string $table, array $names): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop($table, $names);

            return;
        }

        $present = DB::table('information_schema.TABLE_CONSTRAINTS')->where('TABLE_SCHEMA', DB::raw('DATABASE()'))->where('TABLE_NAME', $table)->where('CONSTRAINT_TYPE', 'CHECK')->whereIn('CONSTRAINT_NAME', $names)->pluck('CONSTRAINT_NAME');

        foreach ($present as $name) {
            DB::statement("ALTER TABLE `{$table}` DROP CHECK `{$name}`");
        }
    }

    /**
     * @param  array<string, string>  $checks  constraint name => SQL expression
     */
    private function addChecks(string $table, array $checks): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::add($table, $checks);

            return;
        }

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK ({$expression})");
        }
    }
};
