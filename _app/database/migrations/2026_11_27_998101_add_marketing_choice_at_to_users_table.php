<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the member last saved the marketing-permission choice on the profile. A "no" writes no row in `consents` (only a change
 * does), so the account overview needs this to know that the choice was made (customer-account-dashboard.md §6.6). It grants
 * nothing: permission is still read only from the consent ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dateTime('marketing_choice_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('marketing_choice_at');
        });
    }
};
