<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Quote requests from group members (docs/04-database/schema/customers.md §3, docs/03-domain/b2b.md B2B-24…37). A quote
 * becomes at most one order (`quotes.order_id` unique). The order is placed from a dedicated quote cart whose single line
 * carries the offered unit price, so checkout, stock reservation and VAT use the normal path with a fixed price.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('quotes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_quotes_public_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('customer_group_id')->nullable();
            $table->string('status', 32)->default('requested');
            $table->char('currency_code', 3)->default('TRY');
            $table->unsignedSmallInteger('validity_days')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->text('rejection_note')->nullable();
            $table->unsignedBigInteger('quoted_by_user_id')->nullable();
            $table->dateTime('quoted_at')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->datetimes();

            $table->unique('order_id', 'uq_quotes_order');
            $table->index(['user_id', 'status'], 'ix_quotes_user_status');
            $table->index(['status', 'valid_until'], 'ix_quotes_expiry');
            $table->foreign('user_id', 'fk_quotes_user')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('customer_group_id', 'fk_quotes_group')->references('id')->on('customer_groups')->nullOnDelete();
            $table->foreign('quoted_by_user_id', 'fk_quotes_quoter')->references('id')->on('users')->nullOnDelete();
            $table->foreign('order_id', 'fk_quotes_order')->references('id')->on('orders')->restrictOnDelete();
        }, [
            'ck_quotes_status' => "status IN ('requested', 'quoted', 'accepted', 'rejected', 'expired', 'cancelled')",
            'ck_quotes_quoted_needs_validity' => "status <> 'quoted' OR valid_until IS NOT NULL",
            'ck_quotes_rejected_needs_note' => "status <> 'rejected' OR rejection_note IS NOT NULL",
        ]);

        CheckedTable::create('quote_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('quote_id');
            $table->unsignedSmallInteger('line_no');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id');
            $table->unsignedInteger('width_mm')->nullable();
            $table->unsignedInteger('height_mm')->nullable();
            $table->json('configuration');
            $table->char('configuration_hash', 64);
            $table->unsignedInteger('quantity');
            $table->text('requested_note')->nullable();
            $table->bigInteger('offered_unit_price_minor')->nullable();
            $table->unsignedInteger('pricing_policy_version')->nullable();
            $table->unsignedInteger('price_version')->nullable();
            $table->datetimes();

            $table->unique(['quote_id', 'line_no'], 'uq_quote_items_line');
            $table->foreign('quote_id', 'fk_quote_items_quote')->references('id')->on('quotes')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_quote_items_product')->references('id')->on('products')->restrictOnDelete();
        }, [
            'ck_quote_items_quantity' => 'quantity > 0',
            'ck_quote_items_price' => 'offered_unit_price_minor IS NULL OR offered_unit_price_minor >= 0',
        ]);

        // SQLite rebuilds a table to add a foreign key and then loses its CHECK constraints, so there the relation is
        // enforced by the service layer (same rule as the other ALTER-added keys).
        Schema::table('carts', function (Blueprint $table): void {
            $table->unsignedBigInteger('quote_id')->nullable();
            $table->unique('quote_id', 'uq_carts_quote');

            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('quote_id', 'fk_carts_quote')->references('id')->on('quotes')->restrictOnDelete();
            }
        });

        Schema::table('cart_items', function (Blueprint $table): void {
            $table->bigInteger('fixed_unit_net_minor')->nullable();
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('cart_items', 'fixed_unit_net_minor')) {
            Schema::table('cart_items', function (Blueprint $table): void {
                $table->dropColumn('fixed_unit_net_minor');
            });
        }

        if (Schema::hasColumn('carts', 'quote_id')) {
            Schema::table('carts', function (Blueprint $table): void {
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign('fk_carts_quote');
                }

                $table->dropUnique('uq_carts_quote');
                $table->dropColumn('quote_id');
            });
        }

        Schema::dropIfExists('quote_items');
        Schema::dropIfExists('quotes');
    }
};
