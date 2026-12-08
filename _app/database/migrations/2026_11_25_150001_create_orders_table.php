<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders (docs/04-database/schema/cart-orders.md, SCO-05…SCO-12). quote_id and exchange_of_order_id get FKs with their own tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->collation('utf8mb4_0900_bin');
            $table->string('order_number', 20)->collation('utf8mb4_0900_bin');
            $table->string('source', 32)->default('storefront');
            $table->unsignedBigInteger('cart_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('quote_id')->nullable();
            $table->unsignedBigInteger('exchange_of_order_id')->nullable();
            $table->unsignedBigInteger('zone_id');
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->string('status', 32)->default('pending_payment');
            $table->unsignedInteger('version')->default(1);
            $table->char('currency_code', 3)->collation('utf8mb4_0900_bin');
            $table->unsignedTinyInteger('currency_exponent');
            $table->unsignedBigInteger('fx_rate_id')->nullable();
            $table->bigInteger('fx_rate_numerator')->nullable();
            $table->bigInteger('fx_rate_denominator')->nullable();
            $table->string('fx_rate_source', 32)->nullable();
            $table->string('fx_rate_kind', 32)->nullable();
            $table->date('fx_rate_date')->nullable();
            $table->string('pricing_policy_version', 32);
            $table->string('tax_mode', 32);
            $table->boolean('prices_include_tax');
            $table->bigInteger('subtotal_minor');
            $table->bigInteger('discount_minor')->default(0);
            $table->bigInteger('shipping_gross_minor')->default(0);
            $table->bigInteger('shipping_discount_minor')->default(0);
            $table->bigInteger('shipping_net_minor')->default(0);
            $table->bigInteger('cash_on_delivery_fee_minor')->default(0);
            $table->bigInteger('tax_minor');
            $table->bigInteger('total_minor');
            $table->string('payment_method', 32);
            $table->dateTime('payment_due_at')->nullable();
            $table->string('carrier_code', 32)->nullable();
            $table->string('shipping_service_code', 64)->nullable();
            $table->date('promised_delivery_date')->nullable();
            $table->text('customer_note')->nullable();
            $table->dateTime('created_at')->nullable();
            $table->dateTime('placed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('anonymized_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('public_id', 'uq_orders_public_id');
            $table->unique('order_number', 'uq_orders_order_number');
            $table->unique('cart_id', 'uq_orders_cart');
            $table->unique(['id', 'currency_code'], 'uq_orders_id_currency');
            $table->index(['user_id', 'created_at', 'id'], 'ix_orders_user_created');
            $table->index(['status', 'created_at', 'id'], 'ix_orders_status_created');
            $table->index(['status', 'payment_due_at', 'id'], 'ix_orders_payment_due');
            $table->foreign('cart_id', 'fk_orders_cart')->references('id')->on('carts')->restrictOnDelete();
            $table->foreign('user_id', 'fk_orders_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('exchange_of_order_id', 'fk_orders_exchange_of')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('zone_id', 'fk_orders_zone')->references('id')->on('zones')->restrictOnDelete();
            $table->foreign('locale', 'fk_orders_locale')->references('code')->on('locales')->restrictOnDelete();
            $table->foreign('currency_code', 'fk_orders_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('fx_rate_id', 'fk_orders_fx_rate')->references('id')->on('fx_rates')->restrictOnDelete();
        }, [
            'ck_orders_status' => "status IN ('pending_payment','placed','in_production','quality_check','packed','shipped','delivered','completed','cancelled')",
            'ck_orders_source' => "source IN ('storefront','admin_quick','quote','exchange')",
            'ck_orders_source_cart' => "source <> 'storefront' OR cart_id IS NOT NULL",
            'ck_orders_payment_method' => "payment_method IN ('iyzico','paytr','bank_transfer','cash_on_delivery')",
            'ck_orders_amounts' => 'subtotal_minor >= 0 AND discount_minor >= 0 AND shipping_gross_minor >= 0 AND shipping_discount_minor >= 0 AND shipping_net_minor >= 0 AND cash_on_delivery_fee_minor >= 0 AND tax_minor >= 0 AND total_minor >= 0',
            'ck_orders_shipping_net' => 'shipping_net_minor = shipping_gross_minor - shipping_discount_minor',
            'ck_orders_total' => 'total_minor = subtotal_minor - discount_minor + shipping_net_minor + tax_minor',
            'ck_orders_cod_fee' => "cash_on_delivery_fee_minor = 0 OR payment_method = 'cash_on_delivery'",
            'ck_orders_placed_at' => "status IN ('pending_payment','cancelled') OR placed_at IS NOT NULL",
            'ck_orders_cancelled_at' => "(status = 'cancelled') = (cancelled_at IS NOT NULL)",
            'ck_orders_fx' => "(currency_code = 'TRY' AND fx_rate_numerator IS NULL AND fx_rate_denominator IS NULL AND fx_rate_source IS NULL AND fx_rate_kind IS NULL AND fx_rate_date IS NULL) OR (currency_code <> 'TRY' AND fx_rate_numerator > 0 AND fx_rate_denominator > 0 AND fx_rate_source IS NOT NULL AND fx_rate_kind IS NOT NULL AND fx_rate_date IS NOT NULL)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
