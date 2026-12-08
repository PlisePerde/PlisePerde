<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The catalogues (spec 085, ADR 0779): a hub page and one page per product group (pleated, honeycomb, duette). The two new page
 * kinds join `ck_pages_kind`; what a CMS page cannot hold, the product category a catalogue page presents and its place on the hub,
 * lives in `catalog_pages`, one row per catalogue page (the hub has none). A removed category leaves the page without products
 * instead of removing the page.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting')";

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog')");

        CheckedTable::create('catalog_pages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_catalog_pages_page');
            $table->index('category_id', 'ix_catalog_pages_category');
            $table->index('sort_order', 'ix_catalog_pages_sort');
            $table->foreign('page_id', 'fk_catalog_pages_page')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('category_id', 'fk_catalog_pages_category')->references('id')->on('categories')->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('pages')->whereIn('kind', ['catalog_hub', 'catalog'])->exists()) {
            throw new RuntimeException('Delete the catalogue pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('catalog_pages');
        $this->replaceKinds(self::KINDS_BEFORE);
    }

    private function replaceKinds(string $expression): void
    {
        if (DB::getDriverName() === 'sqlite') {
            SqliteCheckRebuilder::drop('pages', ['ck_pages_kind']);
            SqliteCheckRebuilder::add('pages', ['ck_pages_kind' => $expression]);

            return;
        }

        DB::statement('ALTER TABLE pages DROP CHECK ck_pages_kind');
        DB::statement('ALTER TABLE pages ADD CONSTRAINT ck_pages_kind CHECK ('.$expression.')');
    }
};
