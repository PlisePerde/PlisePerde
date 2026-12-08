<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Meta's approval state of every WhatsApp template per language (BLD-08, BLD-09).
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('whatsapp_template_approvals', function (Blueprint $table): void {
            $table->id();
            $table->string('template_key', 64);
            $table->string('locale', 10);
            $table->string('status', 32);
            $table->string('rejection_reason', 255)->nullable();
            $table->dateTime('synced_at');
            $table->timestamps();

            $table->unique(['template_key', 'locale'], 'uq_whatsapp_template_approvals_template_locale');
        }, [
            'ck_whatsapp_template_approvals_status' => "status in ('approved', 'pending', 'rejected', 'paused', 'disabled')",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_template_approvals');
    }
};
