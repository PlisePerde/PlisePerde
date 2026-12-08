<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use App\Services\Regions\CountryZones;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code_key
 * @property string $currency_code
 * @property string|null $tax_mode
 * @property bool $prices_include_tax
 * @property bool $is_active
 * @property int $sort_order
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['code_key', 'currency_code', 'tax_mode', 'prices_include_tax', 'is_active', 'sort_order'])]
final class Zone extends Model
{
    public function getRouteKeyName(): string
    {
        return 'code_key';
    }

    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'zones';

    protected static function booted(): void
    {
        $flush = static fn () => app(CountryZones::class)->flush();
        self::saved($flush);
        self::deleted($flush);
    }

    protected function casts(): array
    {
        return [
            'prices_include_tax' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<ZoneCountry, $this>
     */
    public function countries(): HasMany
    {
        return $this->hasMany(ZoneCountry::class);
    }

    /**
     * @return HasMany<ZoneTaxRule, $this>
     */
    public function taxRules(): HasMany
    {
        return $this->hasMany(ZoneTaxRule::class);
    }
}
