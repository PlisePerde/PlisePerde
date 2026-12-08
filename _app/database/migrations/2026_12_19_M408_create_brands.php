<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The brands (spec 083, ADR 0777): a hub page and one page per brand. The two new page kinds join `ck_pages_kind`; what a CMS
 * page cannot hold, the brand's name as products spell it (`products.brand`) and its place on the hub, lives in `brands`, one
 * row per brand page (the hub has none).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering')";

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand')");

        CheckedTable::create('brands', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('name', 100);
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_brands_page');
            $table->unique('name', 'uq_brands_name');
            $table->index('sort_order', 'ix_brands_sort');
            $table->foreign('page_id', 'fk_brands_page')->references('id')->on('pages')->cascadeOnDelete();
        }, [
            'ck_brands_name' => "name <> ''",
        ]);
    }

    public function down(): void
    {
        if (DB::table('pages')->whereIn('kind', ['brand_hub', 'brand'])->exists()) {
            throw new RuntimeException('Delete the brand pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('brands');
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
