<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterComparisonsGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The fifth footer group "Karşılaştırmalar" (13.12.2026): its heading leads to the comparisons page; below it the seventeen comparison
 * pages and "Tümünü Görüntüle", in five languages. Added after the groups already in the menu; a group with the same heading is left
 * alone. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterComparisonsGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
