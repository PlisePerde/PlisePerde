<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The warranty of each delivered order line and part, with the end date fixed at registration so a later change of a policy
 * or of the shop time zone never moves it (docs/04-database/schema/customers.md, SCU-08, IAD-62, IAD-63). An admin may
 * give one part another end date with a reason (IAD-68).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('warranty_registrations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('order_item_id');
            $table->string('component_key', 64);
            $table->unsignedSmallInteger('warranty_months');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('override_end_date')->nullable();
            $table->string('override_note', 500)->nullable();
            $table->unsignedBigInteger('override_by_user_id')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->unique(['order_item_id', 'component_key'], 'uq_warranty_registrations_item_component');
            $table->index(['order_id', 'id'], 'ix_warranty_registrations_order');
            $table->foreign(['order_id', 'order_item_id'], 'fk_warranty_registrations_item')->references(['order_id', 'id'])->on('order_items')->restrictOnDelete();
            $table->foreign('override_by_user_id', 'fk_warranty_registrations_user')->references('id')->on('users')->nullOnDelete();
        }, [
            'ck_warranty_registrations_months' => 'warranty_months > 0',
            'ck_warranty_registrations_dates' => 'end_date > start_date',
            'ck_warranty_registrations_override' => 'override_end_date IS NULL OR override_note IS NOT NULL',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_registrations');
    }
};
