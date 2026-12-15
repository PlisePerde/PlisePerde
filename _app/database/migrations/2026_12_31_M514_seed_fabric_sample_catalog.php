<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Database\Seeders\Reference\FabricSampleCatalogSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * The fabric samples (15.12.2026): a fabric of the "fabric" option group for every published colour product of the fabric categories
 * and the draft product "Kumaş Numunesi" with one free variant per fabric. The product is published once the sample envelope's carrier
 * and fee are set. A repeat only adds what is new. Nothing to undo: the sample product is archived in the panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new FabricSampleCatalogSeeder)->run();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void {}
};
