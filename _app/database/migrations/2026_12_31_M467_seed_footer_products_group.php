<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterProductsGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The first footer group "Ürünlerimiz" (13.12.2026): a heading and the seven product categories, in five languages. A language whose
 * footer menu already has links is untouched. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterProductsGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
