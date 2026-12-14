<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FooterCustomerServiceGroupSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The eighth footer group "Müşteri Hizmetleri" (13.12.2026): a plain heading; below it the sign-in, register, account, orders, order lookup, windows, favourites, service requests and appointment pages, in five languages. It takes the eighth place among the groups. A group with the
 * same heading is left alone. Nothing to undo: the group is edited or removed in the menu screen of the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FooterCustomerServiceGroupSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: the content and the footer menus are edited again in the panel. */
    public function down(): void {}
};
