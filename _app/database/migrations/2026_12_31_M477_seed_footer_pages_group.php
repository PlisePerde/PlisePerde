<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterPagesGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The eleventh footer group "Sayfalar" (13.12.2026): a plain heading; below it seven content pages about the product, in five languages. It takes the eleventh place among the groups. A group with the
 * same heading is left alone. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterPagesGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
