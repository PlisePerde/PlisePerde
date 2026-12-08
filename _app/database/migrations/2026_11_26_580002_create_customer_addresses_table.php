<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A member's address book (docs/04-database/schema/customers.md SCU-01, SCU-02). Orders never point here: checkout copies the
 * address into order_addresses. Neighbourhood is free text (Q-65 decision).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_customer_addresses_public_id');
            $table->unsignedBigInteger('user_id');
            $table->string('label', 64)->nullable();
            $table->string('customer_type', 32)->default('individual');
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('company_name', 200)->nullable();
            $table->string('tax_office', 100)->nullable();
            $table->string('tax_number', 16)->nullable();
            $table->string('phone', 16);
            $table->char('country_code', 2)->collation('utf8mb4_0900_bin');
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->string('neighbourhood_name', 150)->nullable();
            $table->string('region_text', 100)->nullable();
            $table->string('city_text', 100)->nullable();
            $table->string('address_line1', 255);
            $table->string('address_line2', 255)->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->text('directions')->nullable();
            $table->string('default_shipping_key', 40)->nullable();
            $table->string('default_billing_key', 40)->nullable();
            $table->datetimes();

            $table->unique('default_shipping_key', 'uq_customer_addresses_default_shipping');
            $table->unique('default_billing_key', 'uq_customer_addresses_default_billing');
            $table->index(['user_id', 'id'], 'ix_customer_addresses_user');
            $table->foreign('user_id', 'fk_customer_addresses_user')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('country_code', 'fk_customer_addresses_country')->references('code')->on('countries')->restrictOnDelete();
            $table->foreign(['province_id', 'district_id'], 'fk_customer_addresses_district')->references(['province_id', 'id'])->on('districts')->restrictOnDelete();
        }, [
            'ck_customer_addresses_type' => "customer_type IN ('individual', 'corporate')",
            'ck_customer_addresses_corporate' => "customer_type <> 'corporate' OR (company_name IS NOT NULL AND tax_number IS NOT NULL)",
            'ck_customer_addresses_turkey' => "country_code <> 'TR' OR (province_id IS NOT NULL AND district_id IS NOT NULL)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
