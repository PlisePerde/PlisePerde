<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The service offerings (spec 082, ADR 0776): a hub page and one page per service the shop offers (sample, survey, measurement
 * support, installation, project). The two new page kinds join `ck_pages_kind`; what a CMS page cannot hold, which service a
 * page is about and its place on the hub, lives in `service_offerings`, one row per service page (the hub has none).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area')";

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering')");

        CheckedTable::create('service_offerings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('offering_key', 16)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_service_offerings_page');
            $table->unique('offering_key', 'uq_service_offerings_key');
            $table->index('sort_order', 'ix_service_offerings_sort');
            $table->foreign('page_id', 'fk_service_offerings_page')->references('id')->on('pages')->cascadeOnDelete();
        }, [
            'ck_service_offerings_key' => "offering_key IN ('sample', 'survey', 'measurement', 'installation', 'project')",
        ]);
    }

    public function down(): void
    {
        if (DB::table('pages')->whereIn('kind', ['service_offering_hub', 'service_offering'])->exists()) {
            throw new RuntimeException('Delete the service offering pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('service_offerings');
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
