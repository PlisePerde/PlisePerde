<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FxRateSource;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * @property int $id
 * @property string $base_currency_code
 * @property string $quote_currency_code
 * @property string $rate_kind
 * @property int $rate_numerator
 * @property int $rate_denominator
 * @property Carbon $rate_date
 * @property FxRateSource $source
 * @property Carbon $fetched_at
 * @property bool $is_stale
 * @property int|null $created_by_user_id
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['base_currency_code', 'quote_currency_code', 'rate_kind', 'rate_numerator', 'rate_denominator', 'rate_date', 'source', 'fetched_at', 'is_stale', 'created_by_user_id'])]
final class FxRate extends Model
{
    #[\Override]
    protected $table = 'fx_rates';

    #[\Override]
    public $timestamps = false;

    /**
     * A stored rate never changes (BLG-17): only the freshness flags move, and those go through the query builder. Saving a changed
     * rate or deleting a row from the model is refused.
     */
    #[\Override]
    protected static function booted(): void
    {
        self::updating(static function (self $rate): void {
            $frozen = array_diff(array_keys($rate->getDirty()), ['fetched_at', 'is_stale']);

            if ($frozen !== []) {
                throw new LogicException('A stored exchange rate is immutable; only fetched_at and is_stale may change.');
            }
        });

        self::deleting(static function (): never {
            throw new LogicException('A stored exchange rate is never deleted.');
        });
    }

    protected function casts(): array
    {
        return [
            'rate_date' => 'date:Y-m-d',
            'source' => FxRateSource::class,
            'fetched_at' => 'datetime',
            'is_stale' => 'boolean',
        ];
    }
}
