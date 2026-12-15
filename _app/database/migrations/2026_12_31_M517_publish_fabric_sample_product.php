<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Kumaş Numunesi" goes live once its envelope is set (settings M128: free, plain "Kargo"; owner's decision 15.12.2026). Only the
 * draft is touched, so a product archived or published by hand stays as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')->where('type', 'fabric_sample')->where('status', PublicationStatus::Draft->value)
            ->update(['status' => PublicationStatus::Published->value, 'published_at' => now(), 'updated_at' => now()]);

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        DB::table('products')->where('type', 'fabric_sample')->where('status', PublicationStatus::Published->value)
            ->update(['status' => PublicationStatus::Draft->value, 'published_at' => null, 'updated_at' => now()]);
    }
};
