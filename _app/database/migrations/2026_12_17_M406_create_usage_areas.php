<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The usage areas (spec 081, ADR 0775): a hub page and one page per space or use (office, kitchen, caravan ...). The two new
 * page kinds join `ck_pages_kind`; what a CMS page cannot hold, the group a page belongs to and its place inside that group,
 * lives in `usage_areas`, one row per usage area page (the hub has none).
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region')";

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area')");

        CheckedTable::create('usage_areas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('group_key', 24)->collation('utf8mb4_0900_bin');
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_usage_areas_page');
            $table->index(['group_key', 'sort_order'], 'ix_usage_areas_group_sort');
            $table->foreign('page_id', 'fk_usage_areas_page')->references('id')->on('pages')->cascadeOnDelete();
        }, [
            'ck_usage_areas_group' => "group_key IN ('housing', 'commercial', 'special_space', 'special_structure', 'vehicle', 'geometric', 'health_education')",
        ]);
    }

    public function down(): void
    {
        if (DB::table('pages')->whereIn('kind', ['usage_area_hub', 'usage_area'])->exists()) {
            throw new RuntimeException('Delete the usage area pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('usage_areas');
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
