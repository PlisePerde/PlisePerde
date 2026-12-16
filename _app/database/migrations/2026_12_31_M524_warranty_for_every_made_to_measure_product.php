<?php

declare(strict_types=1);

use App\Enums\ProductType;
use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Every made-to-measure product carries the terms the white pleated blind was given by hand: 24 months on the mechanism and the fabric,
 * 60 on the profile (owner's decision 16.12.2026). Spare parts and the fabric sample stay without a term. A part a product already
 * has a term for keeps it.
 */
return new class extends Migration
{
    /**
     * @var array<string, int>
     */
    private const array MONTHS = ['mechanism' => 24, 'fabric' => 24, 'profile' => 60];

    public function up(): void
    {
        $now = now();

        foreach (DB::table('products')->where('type', ProductType::MadeToMeasure->value)->pluck('id') as $productId) {
            foreach (self::MONTHS as $component => $months) {
                $exists = DB::table('warranty_policies')->where('product_id', $productId)->whereNull('option_id')->whereNull('category_id')->where('component_key', $component)->exists();

                if (! $exists) {
                    DB::table('warranty_policies')->insert(['public_id' => (string) Str::ulid(), 'product_id' => $productId, 'component_key' => $component, 'warranty_months' => $months, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
                }
            }
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }

    public function down(): void
    {
        // Terms may have been changed by hand since; going back leaves them in place.
    }
};
