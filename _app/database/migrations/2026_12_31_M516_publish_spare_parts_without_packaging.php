<?php

declare(strict_types=1);

use App\Enums\PublicationStatus;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The owner publishes the three spare parts of 15.12.2026 without package sizes and weight (owner's decision, overriding publication
 * condition 9 for these three). Until their packages are entered, a cart holding one is quoted the special shipping fallback. Only a
 * draft is touched, so a part already archived or published by hand stays as it is.
 */
return new class extends Migration
{
    private const array SKUS = ['FORTE-YDK-1', 'FORTE-YDK-2', 'FORTE-YDK-3'];

    public function up(): void
    {
        $ids = DB::table('product_variants')->whereIn('sku_key', self::SKUS)->pluck('product_id')->all();

        DB::table('products')->whereIn('id', $ids)->where('status', PublicationStatus::Draft->value)
            ->update(['status' => PublicationStatus::Published->value, 'published_at' => now(), 'updated_at' => now()]);

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        $ids = DB::table('product_variants')->whereIn('sku_key', self::SKUS)->pluck('product_id')->all();

        DB::table('products')->whereIn('id', $ids)->where('status', PublicationStatus::Published->value)
            ->update(['status' => PublicationStatus::Draft->value, 'published_at' => null, 'updated_at' => now()]);
    }
};
