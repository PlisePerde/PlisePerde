<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The shortest production time of a product in business days. `production_lead_days` stays the longest one (the delivery promise and the
 * planning use it); when the shortest is set and lower, the page, the structured data, the mirror and the feed state a range ("2–4").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->unsignedSmallInteger('production_lead_days_min')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('production_lead_days_min');
        });
    }
};
