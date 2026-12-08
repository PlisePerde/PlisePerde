<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One price tier of a carrier in a zone: from < value <= to, in thousandths (SKR-03). Amount in minor units.
 *
 * @property int $id
 * @property int $carrier_id
 * @property int $zone_id
 * @property string $basis
 * @property int|null $range_from_milli
 * @property int|null $range_to_milli
 * @property string $currency_code
 * @property int $amount_minor
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['carrier_id', 'zone_id', 'basis', 'range_from_milli', 'range_to_milli', 'currency_code', 'amount_minor'])]
final class ShippingRate extends Model
{
    use RecordsAudit;

    public const string AUDIT_LOG = 'settings';

    #[\Override]
    protected $table = 'shipping_rates';

    /**
     * @return BelongsTo<ShippingCarrier, $this>
     */
    public function carrier(): BelongsTo
    {
        return $this->belongsTo(ShippingCarrier::class, 'carrier_id');
    }

    /**
     * @return BelongsTo<Zone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
