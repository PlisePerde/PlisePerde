<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B-008 (a): the districts a field team serves, so the confirm window can warn when a visit lies elsewhere. A list of
 * `districts.id`; empty means the team may go anywhere in the service area (no data, no restriction).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installation_teams', function (Blueprint $table): void {
            $table->json('coverage_district_ids')->nullable()->after('daily_capacity');
        });
    }

    public function down(): void
    {
        Schema::table('installation_teams', function (Blueprint $table): void {
            $table->dropColumn('coverage_district_ids');
        });
    }
};
