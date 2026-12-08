<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An order that closes unpaid gives its campaign use back (KMP-17, SMK-04). The row stays as the record of what happened;
 * `released_at` takes it out of every limit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotion_redemptions', function (Blueprint $table): void {
            $table->dateTime('released_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('promotion_redemptions', function (Blueprint $table): void {
            $table->dropColumn('released_at');
        });
    }
};
