<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterUsageAreasGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The fourth footer group "Kullanım Alanları" (13.12.2026): its heading leads to the hub page; below it the pages of the group and "Tümünü Görüntüle", in
 * five languages. Added after the groups already in the menu; a group with the same heading is left alone. Nothing to undo: the group
 * is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterUsageAreasGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
