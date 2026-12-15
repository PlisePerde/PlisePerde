<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\DuetProductsSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The four colour products of the category "Düet Plise Perde" (15.12.2026): white, cream, grey, anthracite, in five languages, in the
 * series "Düet Perde". The seeder leaves a product that already has its address alone, so a repeat is harmless. Nothing to undo: the
 * products are archived in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new DuetProductsSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
