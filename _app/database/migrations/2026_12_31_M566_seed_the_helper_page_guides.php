<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\StorePageTextsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Writes the guides below the tool of the favourites and the comparison page in every active language (spec 101, ADR-0838, user
 * decision 18.12.2026). A language that already has a guide keeps it; a new install gets them from the reference seeder instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new StorePageTextsSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    /** Forward only: a guide is emptied on the page's SEO screen. */
    public function down(): void {}
};
