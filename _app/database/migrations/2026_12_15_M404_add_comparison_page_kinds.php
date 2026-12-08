<?php

declare(strict_types=1);

use App\Services\Database\SqliteCheckRebuilder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The comparisons hub and its comparison pages are two page kinds of their own, so they have their own screen, sitemap and
 * structured data (spec 079, ADR 0772). They are separate from the systems and from the older `comparison` kind of the Pages screen.
 */
return new class extends Migration
{
    /** The SQLite rebuild switches foreign key enforcement off, which is not possible inside a transaction. */
    public $withinTransaction = false;

    public function up(): void
    {
        $this->replace("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system', 'comparison_hub', 'comparison_item')");
    }

    public function down(): void
    {
        DB::table('pages')->whereIn('kind', ['comparison_hub', 'comparison_item'])->update(['kind' => 'standard']);
        $this->replace("kind IN ('standard', 'legal', 'faq', 'comparison', 'home', 'landing', 'guide', 'system_hub', 'system')");
    }

    private function replace(string $expression): void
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
