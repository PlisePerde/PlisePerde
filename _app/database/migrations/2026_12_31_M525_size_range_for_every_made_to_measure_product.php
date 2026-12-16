<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every made-to-measure product (plain, blackout, day-night, honeycomb, duette and sheer) is made 5–150 cm wide and 5–300 cm high
 * (owner's decision 16.12.2026). A default size outside the new range is pulled inside it, so the stored product stays valid.
 */
return new class extends Migration
{
    private const int MIN_WIDTH_MM = 50;

    private const int MAX_WIDTH_MM = 1500;

    private const int MIN_HEIGHT_MM = 50;

    private const int MAX_HEIGHT_MM = 3000;

    public function up(): void
    {
        foreach (DB::table('products')->where('type', ProductType::MadeToMeasure->value)->get(['id', 'default_width_mm', 'default_height_mm']) as $product) {
            DB::table('products')->where('id', $product->id)->update([
                'min_width_mm' => self::MIN_WIDTH_MM,
                'max_width_mm' => self::MAX_WIDTH_MM,
                'min_height_mm' => self::MIN_HEIGHT_MM,
                'max_height_mm' => self::MAX_HEIGHT_MM,
                'default_width_mm' => max(self::MIN_WIDTH_MM, min(self::MAX_WIDTH_MM, (int) $product->default_width_mm)),
                'default_height_mm' => max(self::MIN_HEIGHT_MM, min(self::MAX_HEIGHT_MM, (int) $product->default_height_mm)),
                'updated_at' => now(),
            ]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // The earlier ranges are not kept: going back leaves the new ones in place.
    }
};
