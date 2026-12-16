<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every mounting of a made-to-measure product follows the product's own range, 5–150 cm wide and 5–300 cm high (M525, owner's decision
 * 16.12.2026), so the narrower per-mounting limits go.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('product_dimension_limits')
            ->whereIn('product_id', DB::table('products')->select('id')->where('type', ProductType::MadeToMeasure->value))
            ->delete();

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // The removed limits are not kept: going back leaves the product ranges alone in force.
    }
};
