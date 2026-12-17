<?php

declare(strict_types=1);

use App\Services\Cache\CacheVersions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
| The Google product category of each top category (G3 audit, 16.12.2026; docs/07-seo-geo/merchant-center.md §2). Ids from
| Google's taxonomy (taxonomy-with-ids.tr-TR.txt): 2885 "Ev ve Bahçe > Dekor > Pencere Dekorları > Pencere Stor ve Jaluzileri"
| for the pleated blinds, 8042 "Ev ve Bahçe > Dekor > Pencere Dekoru Aksesuarları > Pencere Dekoru Yedek Parçaları" for the spare
| parts. A category is matched by its Turkish name and set only while empty; an editor's choice in the category form stays.
*/
return new class extends Migration
{
    private const int BLINDS = 2885;

    private const int SPARE_PARTS = 8042;

    /** @var array<string, int> */
    private const array CATEGORIES = [
        'Düz Plise Perde' => self::BLINDS,
        'Blackout Plise Perde' => self::BLINDS,
        'Gece Gündüz Plise Perde' => self::BLINDS,
        'Petekli Plise Perde' => self::BLINDS,
        'Düet Plise Perde' => self::BLINDS,
        'Tül Plise Perde' => self::BLINDS,
        'Plise Perde Yedek Parça' => self::SPARE_PARTS,
    ];

    public function up(): void
    {
        foreach (self::CATEGORIES as $name => $googleId) {
            $ids = DB::table('category_translations')->where('locale', 'tr')->where('name', $name)->pluck('category_id');

            DB::table('categories')->whereIn('id', $ids)->whereNull('google_product_category_id')->update(['google_product_category_id' => $googleId, 'updated_at' => now()]);
        }

        app(CacheVersions::class)->bumpContentAfterCommit();
    }
};
