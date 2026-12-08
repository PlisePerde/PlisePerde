<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Order contact, addresses, tax lines, status history and checkout idempotency (docs/04-database/schema/cart-orders.md, SCO-04, SCO-10, SCO-11).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_contacts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('email', 254)->nullable();
            $table->string('phone', 16)->nullable();
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->dateTime('anonymized_at')->nullable();

            $table->unique('order_id', 'uq_order_contacts_order');
            $table->foreign('order_id', 'fk_order_contacts_order')->references('id')->on('orders')->restrictOnDelete();
        }, [
            'ck_order_contacts_channel' => 'email IS NOT NULL OR phone IS NOT NULL OR anonymized_at IS NOT NULL',
        ]);

        CheckedTable::create('order_addresses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('kind', 32);
            $table->string('customer_type', 32)->default('individual');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->string('tax_office', 100)->nullable();
            $table->string('tax_number', 20)->nullable();
            $table->char('country_code', 2)->collation('utf8mb4_0900_bin');
            $table->string('province_name', 100);
            $table->string('district_name', 100);
            $table->string('neighbourhood_name', 150)->nullable();
            $table->string('address_line1', 255);
            $table->string('address_line2', 255)->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->text('directions')->nullable();
            $table->string('phone', 16)->nullable();
            $table->dateTime('anonymized_at')->nullable();

            $table->unique(['order_id', 'kind'], 'uq_order_addresses_kind');
            $table->foreign('order_id', 'fk_order_addresses_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('country_code', 'fk_order_addresses_country')->references('code')->on('countries')->restrictOnDelete();
        }, [
            'ck_order_addresses_kind' => "kind IN ('shipping','billing')",
            'ck_order_addresses_type' => "customer_type IN ('individual','corporate')",
            'ck_order_addresses_corporate' => "kind <> 'billing' OR customer_type <> 'corporate' OR (company_name IS NOT NULL AND tax_number IS NOT NULL)",
        ]);

        CheckedTable::create('order_item_tax_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->unsignedTinyInteger('sequence');
            $table->string('tax_code', 32);
            $table->string('jurisdiction_key', 32)->nullable();
            $table->unsignedInteger('rate_numerator');
            $table->unsignedInteger('rate_denominator');
            $table->bigInteger('taxable_minor');
            $table->bigInteger('tax_minor');
            $table->boolean('inclusive_in_display_price');

            $table->unique(['order_item_id', 'sequence'], 'uq_oi_tax_sequence');
            $table->foreign(['order_id', 'order_item_id'], 'fk_oi_tax_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
        }, [
            'ck_oi_tax_denominator' => 'rate_denominator > 0',
        ]);

        CheckedTable::create('order_shipping_tax_lines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedTinyInteger('sequence');
            $table->string('tax_code', 32);
            $table->string('jurisdiction_key', 32)->nullable();
            $table->unsignedInteger('rate_numerator');
            $table->unsignedInteger('rate_denominator');
            $table->bigInteger('taxable_minor');
            $table->bigInteger('tax_minor');
            $table->boolean('inclusive_in_display_price');

            $table->unique(['order_id', 'sequence'], 'uq_os_tax_sequence');
            $table->foreign('order_id', 'fk_os_tax_order')->references('id')->on('orders')->restrictOnDelete();
        }, [
            'ck_os_tax_denominator' => 'rate_denominator > 0',
        ]);

        CheckedTable::create('order_status_history', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('operation_key', 128)->collation('utf8mb4_0900_bin');
            $table->string('reason_code', 32);
            $table->string('actor_type', 32);
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->dateTime('occurred_at');

            $table->unique('operation_key', 'uq_osh_operation');
            $table->index(['order_id', 'occurred_at', 'id'], 'ix_osh_order_time');
            $table->foreign('order_id', 'fk_osh_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('actor_user_id', 'fk_osh_actor')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_osh_actor_type' => "actor_type IN ('system','customer','admin','provider','carrier')",
        ]);

        CheckedTable::create('checkout_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('cart_id');
            $table->string('request_key', 128)->collation('utf8mb4_0900_bin');
            $table->char('request_hash', 64)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('order_id');
            $table->dateTime('created_at')->nullable();

            $table->unique(['cart_id', 'request_key'], 'uq_checkout_requests_key');
            $table->foreign('cart_id', 'fk_checkout_requests_cart')->references('id')->on('carts')->restrictOnDelete();
            $table->foreign('order_id', 'fk_checkout_requests_order')->references('id')->on('orders')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_requests');
        Schema::dropIfExists('order_status_history');
        Schema::dropIfExists('order_shipping_tax_lines');
        Schema::dropIfExists('order_item_tax_lines');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('order_contacts');
    }
};
