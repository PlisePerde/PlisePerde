<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which reminder of which appointment went out (HZM-24): one row per appointment and lead time, so the scheduler can run
 * as often as it likes and a customer still gets each reminder once.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('appointment_reminders', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('appointment_id');
            $table->unsignedSmallInteger('hours_before');
            $table->dateTime('sent_at');

            $table->unique(['appointment_id', 'hours_before'], 'uq_appointment_reminders_lead');
            $table->foreign('appointment_id', 'fk_appointment_reminders_appointment')->references('id')->on('appointments')->cascadeOnDelete();
        }, ['ck_appointment_reminders_hours' => 'hours_before > 0']);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_reminders');
    }
};
