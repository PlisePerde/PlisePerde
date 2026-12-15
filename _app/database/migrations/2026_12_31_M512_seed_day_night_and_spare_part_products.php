<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\DayNightAndSparePartProductsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The owner's products of 15.12.2026 in five languages: five day-night double pleated blinds in "Gece Gündüz Plise Perde" (published)
 * and three spare parts in "Plise Perde Yedek Parça" (drafts until their package sizes and weight are entered). The seeder leaves a
 * product that already has its address alone, so a repeat is harmless. Nothing to undo: the products are archived in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DayNightAndSparePartProductsSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
