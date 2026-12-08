<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Enums\PriceVatDisplay;
use App\Models\Zone;
use App\Services\Cache\CacheVersions;
use App\Services\Settings\SettingsImpactMap;
use Illuminate\Support\Facades\DB;

/**
 * The shop-wide choice of how prices are listed: every active zone at once. A product with its own choice keeps it.
 */
final readonly class ShopVatDisplay
{
    public function __construct(private SettingsImpactMap $impact, private CacheVersions $versions) {}

    /**
     * @return int zones that changed
     */
    public function set(PriceVatDisplay $display): int
    {
        $changed = DB::transaction(static function () use ($display): int {
            $count = 0;

            foreach (Zone::query()->where('is_active', true)->lockForUpdate()->get() as $zone) {
                $zone->prices_include_tax = $display === PriceVatDisplay::Included;

                if ($zone->isDirty('prices_include_tax')) {
                    $zone->save();
                    $count++;
                }
            }

            return $count;
        });

        if ($changed > 0) {
            foreach ($this->impact->cachesFor('tax') as $cache) {
                $this->versions->bump($cache);
            }
        }

        return $changed;
    }
}
