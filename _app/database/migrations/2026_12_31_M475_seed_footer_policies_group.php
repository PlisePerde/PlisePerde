<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterPoliciesGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The tenth footer group "Politikalarımız" (13.12.2026): its heading leads to the policies page; below it the eleven policies and notices, in five languages. It takes the tenth place among the groups. A group with the
 * same heading is left alone. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterPoliciesGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
