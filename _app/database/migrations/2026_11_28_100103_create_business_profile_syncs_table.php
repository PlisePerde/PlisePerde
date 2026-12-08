<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the Google Business Profile still has to be updated after the contact settings changed (AI-26). The profile is edited by
 * hand, so the panel keeps asking until someone marks the current contact values as copied there. One row.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_profile_syncs', function (Blueprint $table): void {
            $table->id();
            $table->char('fingerprint', 64);
            $table->char('confirmed_fingerprint', 64)->nullable();
            $table->dateTime('changed_at');
            $table->dateTime('confirmed_at')->nullable();
            $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
            $table->datetimes();

            $table->foreign('confirmed_by_user_id', 'fk_business_profile_syncs_user')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_profile_syncs');
    }
};
