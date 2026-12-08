<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Customer groups and dealer discounts (docs/04-database/schema/customers.md §1, docs/03-domain/b2b.md). A customer is in
 * at most one group (Q-71); a discount applies to everything, one category or one product, and the most specific wins.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('customer_groups', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_customer_groups_public_id');
            $table->string('code_key', 64)->collation('utf8mb4_0900_bin');
            $table->string('name', 100);
            $table->boolean('is_dealer_group')->default(false);
            $table->boolean('allows_quotes')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedTinyInteger('dealer_key')->nullable();
            $table->datetimes();

            $table->unique('code_key', 'uq_customer_groups_code');
            $table->unique('dealer_key', 'uq_customer_groups_dealer');
        }, [
            'ck_customer_groups_dealer_key' => '(is_dealer_group = 1 AND dealer_key = 1) OR (is_dealer_group = 0 AND dealer_key IS NULL)',
        ]);

        CheckedTable::create('customer_group_discounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('customer_group_id');
            $table->string('scope', 32);
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedInteger('discount_bp');
            $table->string('scope_key', 64);
            $table->dateTime('valid_from')->nullable();
            $table->dateTime('valid_until')->nullable();
            $table->datetimes();

            $table->unique(['customer_group_id', 'scope_key'], 'uq_group_discounts_scope');
            $table->foreign('customer_group_id', 'fk_group_discounts_group')->references('id')->on('customer_groups')->cascadeOnDelete();
            $table->foreign('category_id', 'fk_group_discounts_category')->references('id')->on('categories')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_group_discounts_product')->references('id')->on('products')->cascadeOnDelete();
        }, [
            'ck_group_discounts_bp' => 'discount_bp BETWEEN 1 AND 10000',
            'ck_group_discounts_scope' => "(scope = 'all' AND category_id IS NULL AND product_id IS NULL) OR (scope = 'category' AND category_id IS NOT NULL AND product_id IS NULL) OR (scope = 'product' AND product_id IS NOT NULL AND category_id IS NULL)",
            'ck_group_discounts_window' => 'valid_until IS NULL OR valid_from IS NULL OR valid_until > valid_from',
        ]);

        Schema::table('users', function (Blueprint $table): void {
            $table->unsignedBigInteger('customer_group_id')->nullable();

            // SQLite would rebuild the table to add the key and lose its CHECK constraints; there the service layer enforces it.
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('customer_group_id', 'fk_users_customer_group')->references('id')->on('customer_groups')->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('fk_users_customer_group');
            }

            $table->dropColumn('customer_group_id');
        });
        Schema::dropIfExists('customer_group_discounts');
        Schema::dropIfExists('customer_groups');
    }
};
