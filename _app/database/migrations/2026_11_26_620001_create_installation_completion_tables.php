<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What the installation team records at the customer's door: before/after photos, a checklist and the customer's confirmation
 * (docs/03-domain/services-appointments.md HZM-38..HZM-45, docs/04-database/schema/customers.md §4). Photos stay on the private disk.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('appointment_photos', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->string('phase', 8);
            $table->string('path', 255);
            $table->char('sha256', 64);
            $table->unsignedInteger('size_kb');
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->dateTime('created_at');

            $table->unique('path', 'uq_appointment_photos_path');
            $table->unique(['appointment_id', 'sha256'], 'uq_appointment_photos_content');
            $table->index(['appointment_id', 'phase'], 'ix_appointment_photos_phase');
            $table->foreign('appointment_id', 'fk_appointment_photos_appointment')->references('id')->on('appointments')->cascadeOnDelete();
            $table->foreign('uploaded_by_user_id', 'fk_appointment_photos_user')->references('id')->on('users')->nullOnDelete();
        }, ['ck_appointment_photos_phase' => "phase IN ('before', 'after')"]);

        CheckedTable::create('installation_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->string('product_type_key', 32)->nullable();
            $table->boolean('is_mandatory')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->index(['is_active', 'sort_order'], 'ix_checklist_items_active');
        });

        CheckedTable::create('installation_checklist_item_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('item_id');
            $table->string('locale', 10);
            $table->string('label', 200);

            $table->unique(['item_id', 'locale'], 'uq_checklist_translations_item_locale');
            $table->foreign('item_id', 'fk_checklist_translations_item')->references('id')->on('installation_checklist_items')->cascadeOnDelete();
        });

        CheckedTable::create('delivery_confirmations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
            $table->string('method', 24);
            $table->string('signer_name', 200)->nullable();
            $table->json('checklist_snapshot')->nullable();
            $table->dateTime('confirmed_at');
            $table->datetimes();

            $table->unique('appointment_id', 'uq_delivery_confirmations_appointment');
            $table->foreign('order_id', 'fk_delivery_confirmations_order')->references('id')->on('orders')->nullOnDelete();
            $table->foreign('appointment_id', 'fk_delivery_confirmations_appointment')->references('id')->on('appointments')->restrictOnDelete();
            $table->foreign('confirmed_by_user_id', 'fk_delivery_confirmations_user')->references('id')->on('users')->nullOnDelete();
        }, ['ck_delivery_confirmations_method' => "method IN ('on_screen_signature', 'sms_code')"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_confirmations');
        Schema::dropIfExists('installation_checklist_item_translations');
        Schema::dropIfExists('installation_checklist_items');
        Schema::dropIfExists('appointment_photos');
    }
};
