<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterRegionStripSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The service-region strip of the footer moves into the secondary footer menu (13.12.2026): six provinces, eight districts and the
 * hub, visible without a click, instead of all 82 provinces in a closed list. A filled menu is left alone. Nothing to undo: the strip
 * is edited or emptied in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterRegionStripSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
