<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Installation teams and appointments (docs/04-database/schema/customers.md §4, docs/03-domain/services-appointments.md).
 * The service area is not a table: it lives in `services.service_provinces` / `services.excluded_districts` (Q-114 decision).
 * Appointment rows are personal data; every status change is written to `appointment_status_history` (HZM-22).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('installation_teams', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->unsignedTinyInteger('daily_capacity')->default(4);
            $table->boolean('is_active')->default(true);
            $table->datetimes();

            $table->unique('name', 'uq_installation_teams_name');
        }, ['ck_installation_teams_capacity' => 'daily_capacity > 0']);

        CheckedTable::create('installation_team_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('installation_team_id');
            $table->unsignedBigInteger('user_id');
            $table->boolean('is_lead')->default(false);
            $table->dateTime('created_at');

            $table->unique(['installation_team_id', 'user_id'], 'uq_team_members_team_user');
            $table->foreign('installation_team_id', 'fk_team_members_team')->references('id')->on('installation_teams')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_team_members_user')->references('id')->on('users')->cascadeOnDelete();
        });

        CheckedTable::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique('uq_appointments_public_id');
            $table->string('kind', 32);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('order_id')->nullable();
            $table->unsignedBigInteger('installation_team_id')->nullable();
            $table->string('contact_name', 150);
            $table->string('contact_phone', 16);
            $table->string('contact_email', 254)->nullable();
            $table->json('address_snapshot')->nullable();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->date('preferred_date')->nullable();
            $table->string('preferred_slot', 16)->nullable();
            $table->dateTime('scheduled_start_at')->nullable();
            $table->dateTime('scheduled_end_at')->nullable();
            $table->unsignedTinyInteger('party_size')->nullable();
            $table->string('status', 32)->default('requested');
            $table->string('outcome', 32)->nullable();
            $table->text('note')->nullable();
            $table->string('locale', 10);
            $table->unsignedInteger('version')->default(1);
            $table->datetimes();

            $table->index(['installation_team_id', 'scheduled_start_at', 'id'], 'ix_appointments_team_time');
            $table->index(['status', 'preferred_date'], 'ix_appointments_status_date');
            $table->index(['user_id', 'created_at'], 'ix_appointments_user');
            $table->foreign('user_id', 'fk_appointments_user')->references('id')->on('users')->nullOnDelete();
            $table->foreign('order_id', 'fk_appointments_order')->references('id')->on('orders')->nullOnDelete();
            $table->foreign('installation_team_id', 'fk_appointments_team')->references('id')->on('installation_teams')->nullOnDelete();
            $table->foreign('province_id', 'fk_appointments_province')->references('id')->on('provinces')->nullOnDelete();
            $table->foreign('district_id', 'fk_appointments_district')->references('id')->on('districts')->nullOnDelete();
        }, [
            'ck_appointments_kind' => "kind IN ('measurement', 'survey', 'installation', 'showroom_visit', 'service_visit')",
            'ck_appointments_status' => "status IN ('requested', 'confirmed', 'rescheduled', 'in_progress', 'completed', 'disputed', 'no_show', 'cancelled')",
            'ck_appointments_slot' => "preferred_slot IS NULL OR preferred_slot IN ('morning', 'afternoon', 'evening')",
            'ck_appointments_outcome' => "outcome IS NULL OR outcome IN ('quote_given', 'order_placed', 'no_sale')",
            'ck_appointments_times' => 'scheduled_end_at IS NULL OR scheduled_end_at > scheduled_start_at',
            'ck_appointments_party' => 'party_size IS NULL OR party_size > 0',
        ]);

        CheckedTable::create('appointment_status_history', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->string('actor_type', 16);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('reason', 500)->nullable();
            $table->dateTime('created_at');

            $table->index(['appointment_id', 'id'], 'ix_appointment_history_appointment');
            $table->foreign('appointment_id', 'fk_appointment_history_appointment')->references('id')->on('appointments')->cascadeOnDelete();
        }, ['ck_appointment_history_actor' => "actor_type IN ('customer', 'admin', 'team', 'system')"]);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_status_history');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('installation_team_members');
        Schema::dropIfExists('installation_teams');
    }
};
