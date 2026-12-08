<?php

declare(strict_types=1);

namespace App\Models;

use App\Observers\ListingCacheObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * One audience a promotion is limited to: a zone, customer group, segment, customer or channel. `eligibility_key` is derived from them.
 *
 * @property int $id
 * @property int $promotion_id
 * @property string $eligibility_kind
 * @property int|null $zone_id
 * @property int|null $customer_group_id
 * @property int|null $segment_id
 * @property int|null $user_id
 * @property string|null $channel_key
 * @property string $eligibility_key
 */
#[ObservedBy(ListingCacheObserver::class)]
#[Fillable(['promotion_id', 'eligibility_kind', 'zone_id', 'customer_group_id', 'segment_id', 'user_id', 'channel_key', 'eligibility_key'])]
final class PromotionEligibility extends Model
{
    #[\Override]
    public $timestamps = false;

    #[\Override]
    protected $table = 'promotion_eligibilities';
}
