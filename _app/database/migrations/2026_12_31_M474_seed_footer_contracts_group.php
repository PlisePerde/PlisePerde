<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterContractsGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The ninth footer group "Sözleşmelerimiz" (13.12.2026): its heading leads to the contracts page; below it the seven contracts and terms, in five languages. It takes the ninth place among the groups. A group with the
 * same heading is left alone. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterContractsGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
