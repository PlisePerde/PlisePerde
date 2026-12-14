<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\BlackoutProductsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The five colour products of the category "Blackout Plise Perde" (13.12.2026): white, light grey, grey, brown, anthracite, in five
 * languages, with the colour "Açık Gri" and the series "Blackout Plise Perde". The seeder leaves a product that already has its address
 * alone, so a repeat is harmless. Nothing to undo: the products are archived in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new BlackoutProductsSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
