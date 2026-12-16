<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a store review was written (owner's decision 16.12.2026): empty for a review a customer left on this site after an
 * order, `google_maps` for a review the shop copied word for word from its Google profile, `owner` for a review the shop's owner
 * wrote under their own name after ordering. Such a review shows where it comes from and stays out of the site's own rating markup, since search engines take only reviews collected on the site there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_reviews', static function (Blueprint $table): void {
            $table->string('source', 32)->nullable()->after('author_display_name');
        });
    }

    public function down(): void
    {
        Schema::table('store_reviews', static function (Blueprint $table): void {
            $table->dropColumn('source');
        });
    }
};
