<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The admin list of frequently asked questions shows every row, active or not, by `sort_order`; the (is_active, sort_order) index
 * serves only the storefront filter, so the panel sorted through a temporary B-tree. Additive. docs/04-database/schema/content.md (faqs).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', static function (Blueprint $table): void {
            $table->index('sort_order', 'ix_faqs_sort');
        });
    }

    public function down(): void
    {
        Schema::table('faqs', static function (Blueprint $table): void {
            $table->dropIndex('ix_faqs_sort');
        });
    }
};
