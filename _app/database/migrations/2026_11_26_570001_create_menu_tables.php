<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Navigation menus per location and language (docs/04-database/schema/content.md §1). An item points at exactly one target
 * kind; the depth limit of two levels is kept by MenuEditor.
 */
return new class extends Migration
{
    public function up(): void
    {
        CheckedTable::create('menus', function (Blueprint $table): void {
            $table->id();
            $table->string('location_key', 64);
            $table->string('locale', 10)->collation('utf8mb4_0900_bin');
            $table->datetimes();

            $table->unique(['location_key', 'locale'], 'uq_menus_location_locale');
            $table->foreign('locale', 'fk_menus_locale')->references('code')->on('locales')->restrictOnDelete();
        }, [
            'ck_menus_location' => "location_key IN ('header', 'footer_primary', 'footer_secondary', 'mobile_tab')",
        ]);

        CheckedTable::create('menu_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('menu_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('label', 100);
            $table->string('link_kind', 32);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedBigInteger('page_id')->nullable();
            $table->unsignedBigInteger('post_id')->nullable();
            $table->string('route_key', 64)->nullable();
            $table->string('url', 2048)->nullable();
            $table->string('icon_key', 32)->nullable();
            $table->boolean('opens_new_tab')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->datetimes();

            $table->index(['menu_id', 'parent_id', 'sort_order'], 'ix_menu_items_menu_parent_sort');
            $table->foreign('menu_id', 'fk_menu_items_menu')->references('id')->on('menus')->cascadeOnDelete();
            $table->foreign('parent_id', 'fk_menu_items_parent')->references('id')->on('menu_items')->cascadeOnDelete();
            $table->foreign('product_id', 'fk_menu_items_product')->references('id')->on('products')->restrictOnDelete();
            $table->foreign('category_id', 'fk_menu_items_category')->references('id')->on('categories')->restrictOnDelete();
            $table->foreign('page_id', 'fk_menu_items_page')->references('id')->on('pages')->restrictOnDelete();
            $table->foreign('post_id', 'fk_menu_items_post')->references('id')->on('posts')->restrictOnDelete();
        }, [
            'ck_menu_items_kind' => "link_kind IN ('product', 'category', 'page', 'post', 'route', 'url')",
            'ck_menu_items_target' => "(link_kind = 'product' AND product_id IS NOT NULL AND category_id IS NULL AND page_id IS NULL AND post_id IS NULL AND route_key IS NULL AND url IS NULL)"
                ." OR (link_kind = 'category' AND category_id IS NOT NULL AND product_id IS NULL AND page_id IS NULL AND post_id IS NULL AND route_key IS NULL AND url IS NULL)"
                ." OR (link_kind = 'page' AND page_id IS NOT NULL AND product_id IS NULL AND category_id IS NULL AND post_id IS NULL AND route_key IS NULL AND url IS NULL)"
                ." OR (link_kind = 'post' AND post_id IS NOT NULL AND product_id IS NULL AND category_id IS NULL AND page_id IS NULL AND route_key IS NULL AND url IS NULL)"
                ." OR (link_kind = 'route' AND route_key IS NOT NULL AND product_id IS NULL AND category_id IS NULL AND page_id IS NULL AND post_id IS NULL AND url IS NULL)"
                ." OR (link_kind = 'url' AND url IS NOT NULL AND product_id IS NULL AND category_id IS NULL AND page_id IS NULL AND post_id IS NULL AND route_key IS NULL)",
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
    }
};
