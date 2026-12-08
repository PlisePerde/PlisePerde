<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * B2B-16: whether a promotion may also reduce a line that already carries a dealer discount. Off by default, so a dealer price
 * is never discounted twice unless the campaign says so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->boolean('is_combinable_with_group_discount')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            $table->dropColumn('is_combinable_with_group_discount');
        });
    }
};
