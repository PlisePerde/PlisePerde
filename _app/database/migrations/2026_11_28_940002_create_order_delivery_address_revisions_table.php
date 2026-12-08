<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A delivery address corrected before the parcel leaves, kept as its own append-only shipping record: the order's copy of the
 * address it was sold with never changes (SPR-10, contract.md `order_addresses`).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('order_delivery_address_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedSmallInteger('sequence');
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('company_name', 255)->nullable();
            $table->string('province_name', 100);
            $table->string('district_name', 100);
            $table->string('neighbourhood_name', 150)->nullable();
            $table->string('address_line1', 255);
            $table->string('address_line2', 255)->nullable();
            $table->string('postal_code', 16)->nullable();
            $table->text('directions')->nullable();
            $table->string('phone', 16)->nullable();
            $table->string('reason', 500);
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('anonymized_at')->nullable();

            $table->unique(['order_id', 'sequence'], 'uq_order_delivery_address_revisions_sequence');
            $table->foreign('order_id', 'fk_order_delivery_address_revisions_order')->references('id')->on('orders')->restrictOnDelete();
            $table->foreign('created_by_user_id', 'fk_order_delivery_address_revisions_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_order_delivery_address_revisions_sequence' => 'sequence > 0',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_delivery_address_revisions');
    }
};
