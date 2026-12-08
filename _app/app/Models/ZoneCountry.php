<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use App\Services\Regions\CountryZones;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * Binds a country to exactly one selling zone (BLG-03, BLG-04).
 *
 * @property int $id
 * @property int $zone_id
 * @property string $country_code
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['zone_id', 'country_code'])]
final class ZoneCountry extends Model
{
    #[\Override]
    protected $table = 'zone_countries';

    protected static function booted(): void
    {
        $flush = static fn () => app(CountryZones::class)->flush();
        self::saved($flush);
        self::deleted($flush);
    }

    #[\Override]
    public $timestamps = false;
}
