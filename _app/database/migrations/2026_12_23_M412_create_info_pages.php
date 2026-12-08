<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The eight single information pages (spec 087, ADR 0781): frequently asked questions, features, price calculator, prices, colours,
 * varieties, models and customer reviews. The new page kind `info` joins `ck_pages_kind`; `info_pages` names which of the eight a page
 * is, one row per page and one page per key. The frequently asked questions page is the `faq` page that already existed, so it has a row
 * but no new kind. A removed page row removes its key row, never the other way round.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog')";

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog', 'info')");

        CheckedTable::create('info_pages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('info_key', 24)->collation('utf8mb4_0900_bin');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_info_pages_page');
            $table->unique('info_key', 'uq_info_pages_key');
            $table->foreign('page_id', 'fk_info_pages_page')->references('id')->on('pages')->cascadeOnDelete();
        }, [
            'ck_info_pages_key' => "info_key IN ('faq', 'features', 'price_calculator', 'prices', 'colours', 'varieties', 'models', 'reviews')",
        ]);
    }

    public function down(): void
    {
        if (DB::table('pages')->where('kind', 'info')->exists()) {
            throw new RuntimeException('Delete the information pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('info_pages');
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
