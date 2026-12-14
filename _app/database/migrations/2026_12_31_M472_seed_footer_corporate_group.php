<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterCorporateGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The seventh footer group "Kurumsal" (13.12.2026): its heading leads to the corporate page; below it the company pages, the contact page and the blog; the sixth place stays free, in five languages. It takes the seventh place among the groups. A group with the
 * same heading is left alone. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterCorporateGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
