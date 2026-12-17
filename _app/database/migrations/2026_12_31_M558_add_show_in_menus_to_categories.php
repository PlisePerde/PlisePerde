<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A root category may stay out of the lists that name every category (header, mobile menu, home page) while its page, sitemap
 * entry and mirror stay live (ADR-0832): "Ücretsiz Numune Kumaşlar" is reached from the header's highlighted link only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', static function (Blueprint $table): void {
            $table->boolean('show_in_menus')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('categories', static function (Blueprint $table): void {
            $table->dropColumn('show_in_menus');
        });
    }
};
