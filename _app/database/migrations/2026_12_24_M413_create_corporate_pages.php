<?php

declare(strict_types=1);

use App\Services\Database\CheckedTable;
use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The corporate hub and its pages (spec 090, ADR 0784). Two new page kinds join `ck_pages_kind`: `corporate_hub` (the one hub) and
 * `corporate` (about, references, gallery, sustainability, child safety, dealership, bank accounts). `corporate_pages` names which of
 * them a page is, one row per page and one page per key; the hub has the key `hub`. A removed page row removes its key row, never the
 * other way round.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    private const string KINDS_BEFORE = "kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog', 'info')";

    public function up(): void
    {
        $this->replaceKinds("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item', 'service_region_hub', 'service_region', 'usage_area_hub', 'usage_area', 'service_offering_hub', 'service_offering', 'brand_hub', 'brand', 'mounting_hub', 'mounting', 'catalog_hub', 'catalog', 'info', 'corporate_hub', 'corporate')");

        CheckedTable::create('corporate_pages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('page_id');
            $table->string('corporate_key', 24)->collation('utf8mb4_0900_bin');
            $table->dateTime('created_at')->nullable();
            $table->dateTime('updated_at')->nullable();

            $table->unique('page_id', 'uq_corporate_pages_page');
            $table->unique('corporate_key', 'uq_corporate_pages_key');
            $table->foreign('page_id', 'fk_corporate_pages_page')->references('id')->on('pages')->cascadeOnDelete();
        }, [
            'ck_corporate_pages_key' => "corporate_key IN ('hub', 'about', 'references', 'gallery', 'sustainability', 'child_safety', 'dealership', 'bank_accounts')",
        ]);
    }

    public function down(): void
    {
        if (DB::table('pages')->whereIn('kind', ['corporate_hub', 'corporate'])->exists()) {
            throw new RuntimeException('Delete the corporate pages in the panel before rolling this migration back.');
        }

        Schema::dropIfExists('corporate_pages');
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
