<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Category mapping for Google Merchant Center (docs/07-seo-geo/merchant-center.md §2): the numeric id of the Google product
 * taxonomy entry. Empty means "inherit from the parent category".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->unsignedInteger('google_product_category_id')->nullable()->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn('google_product_category_id');
        });
    }
};
