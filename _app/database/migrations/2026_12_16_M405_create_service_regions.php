<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The service regions (spec 080, ADR 0774): a hub page and one page per country, province, area and district, in the default
 * language only. The two new page kinds join `ck_pages_kind`; what a CMS page cannot hold (where the region sits in the tree,
 * which reference-data row it stands for, the delivery time) lives in `service_regions`, one row per region page.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region')");

        CheckedTable::create('service_regions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->unsignedBigInteger('parent_page_id')->nullable();
            $table->string('level', 16)->collation('utf8mb4_0900_bin');
            $table->string('place_name', 120);
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('district_id')->nullable();
            $table->unsignedSmallInteger('delivery_min_days');
            $table->unsignedSmallInteger('delivery_max_days');
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_service_regions_page');
            $table->index(['parent_page_id', 'sort_order'], 'ix_service_regions_parent_sort');
            $table->index('province_id', 'ix_service_regions_province');
            $table->foreign('page_id', 'fk_service_regions_page')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('parent_page_id', 'fk_service_regions_parent')->references('id')->on('pages')->restrictOnDelete();
            $table->foreign('province_id', 'fk_service_regions_province')->references('id')->on('provinces')->restrictOnDelete();
            $table->foreign('district_id', 'fk_service_regions_district')->references('id')->on('districts')->restrictOnDelete();
        }, [
            'ck_service_regions_level' => "level IN ('country', 'area', 'province', 'district')",
            'ck_service_regions_delivery' => 'delivery_min_days >= 1 AND delivery_max_days >= delivery_min_days',
            'ck_service_regions_district' => 'district_id IS NULL OR province_id IS NOT NULL',
        ]);
    }

    public function down(): void
    {
        if (DB::table('pages')->whereIn('kind', ['service_region_hub', 'service_region'])->exists()) {
            throw new RuntimeException('Delete the service region pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('service_regions');
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item')");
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
