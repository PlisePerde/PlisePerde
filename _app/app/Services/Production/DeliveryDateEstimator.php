<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Exceptions\Production\SchedulingException;
use App\Models\Cart;
use App\Settings\GeneralSettings;
use App\Settings\ProductionSettings;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The one estimated delivery range shown on the product page, cart and checkout (SHB-15, MSF-26): the production end day from the
 * first free capacity, plus packing days and the carriers' transit days in the zone (URT-28); material the stock lacks adds its supply lead time first (Q-60); the measurement visit wait (a setting, ADR-0402) is added to the same start offset. It answers null whenever an input
 * is not set up (packing days, a capacity template or an active carrier): no date is better than an invented one.
 */
final readonly class DeliveryDateEstimator
{
    public function __construct(private ProductionScheduler $scheduler, private DeliveryEstimator $estimator, private ProductionSettings $production, private CartSupplyDelay $supply, private GeneralSettings $general) {}

    /**
     * The estimate for what a cart holds: every made-to-measure unit needs production capacity; null when nothing needs producing.
     */
    public function forCart(Cart $cart): ?string
    {
        $range = $this->rangeForCart($cart);

        return $range === null ? null : $this->label($range, app()->getLocale());
    }

    /**
     * @param  array{min: int, max: int}|null  $transit  the chosen carrier's transit days; without a choice the range of every
     *                                                   active carrier of the cart's zone is used (URT-29)
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    public function rangeForCart(Cart $cart, ?array $transit = null): ?array
    {
        $load = $this->madeToMeasure($cart)
            ->selectRaw('coalesce(sum(i.quantity), 0) as units, coalesce(sum(i.width_mm * i.height_mm * i.quantity), 0) as area_mm2')->first();
        $units = (int) ($load->units ?? 0);

        $leadDays = (int) $this->madeToMeasure($cart)->max('p.production_lead_days');

        return $units > 0 ? $this->forUnits($units, (int) $cart->zone_id, $this->supply->daysFor($cart), $transit, (int) ($load->area_mm2 ?? 0), $leadDays) : null;
    }

    /**
     * The range of a cart that needs no production (standard products and samples on the shelf) with one carrier's transit days: the
     * goods are ready today, or tomorrow once the day's cut-off has passed, plus the days a missing material takes to arrive; null
     * when packing days are not set up or the cart holds a made-to-measure line (that one has its own range).
     *
     * @param  array{min: int, max: int}  $transit
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    public function rangeForStockCart(Cart $cart, array $transit): ?array
    {
        if ($this->production->packing_days === null || $this->madeToMeasure($cart)->exists() || ! $cart->items()->exists()) {
            return null;
        }

        $local = CarbonImmutable::now($this->general->timezone);
        $cutoff = $this->production->daily_cutoff_time;
        $ready = $cutoff !== null && $local->format('H:i') > $cutoff ? $local->addDay() : $local;

        return $this->estimator->estimateFromStock($ready->startOfDay()->addDays($this->supply->daysFor($cart)), $transit['min'], $transit['max']);
    }

    /**
     * "7 Aralık–9 Aralık" in the page language: one format for every surface.
     *
     * @param  array{earliest: CarbonImmutable, latest: CarbonImmutable}  $range
     */
    public function label(array $range, string $locale): string
    {
        return $range['earliest']->settings(['locale' => $locale])->isoFormat('D MMMM').'–'.$range['latest']->settings(['locale' => $locale])->isoFormat('D MMMM');
    }

    /**
     * @param  array{min: int, max: int}|null  $transit
     * @return array{earliest: CarbonImmutable, latest: CarbonImmutable}|null
     */
    public function forUnits(int $units, int $zoneId, int $supplyDays = 0, ?array $transit = null, int $areaMm2 = 0, int $leadDays = 0): ?array
    {
        if ($this->production->packing_days === null || $units < 1) {
            return null;
        }

        $transit ??= $this->transitDays($zoneId);

        if ($transit === null) {
            return null;
        }

        try {
            $startsAt = now()->addDays($supplyDays + $this->production->measurement_wait_days);
            $plan = $this->scheduler->plan($units, $startsAt, areaMm2: $areaMm2);
        } catch (SchedulingException) {
            return null;
        }

        return $this->estimator->estimate($this->notBeforeLeadTime($plan->end, $startsAt, $leadDays), $transit['min'], $transit['max']);
    }

    /**
     * The day one made-to-measure piece ordered now is handed to the carrier: the production end the delivery range starts from,
     * plus the packing days. The product page's dispatch line states this day, so it never promises less than the range below it.
     */
    public function handOverDay(int $leadDays): ?CarbonImmutable
    {
        if ($this->production->packing_days === null) {
            return null;
        }

        try {
            $startsAt = now()->addDays($this->production->measurement_wait_days);
            $plan = $this->scheduler->plan(1, $startsAt);
        } catch (SchedulingException) {
            return null;
        }

        return $this->estimator->addShippingDays($this->notBeforeLeadTime($plan->end, $startsAt, $leadDays), (int) $this->production->packing_days);
    }

    /**
     * The product's own production time (`production_lead_days`, shipping days) is a floor under the capacity plan: free capacity
     * never makes the goods ready sooner than the time the page promises for producing them.
     */
    private function notBeforeLeadTime(CarbonImmutable $productionEnd, \DateTimeInterface $startsAt, int $leadDays): CarbonImmutable
    {
        if ($leadDays < 1) {
            return $productionEnd;
        }

        $floor = $this->estimator->addShippingDays(CarbonImmutable::instance($startsAt)->setTimezone($this->general->timezone)->startOfDay(), $leadDays);

        return $floor->greaterThan($productionEnd) ? $floor : $productionEnd;
    }

    private function madeToMeasure(Cart $cart): Builder
    {
        return DB::table('cart_items as i')->join('products as p', 'p.id', '=', 'i.product_id')->where('i.cart_id', $cart->id)->where('p.type', 'made_to_measure');
    }

    /**
     * The shortest and the longest carrier transit (business days) among the active carriers of a zone, or of one of them;
     * null without one. A carrier code that is no longer active in the zone falls back to every active carrier.
     *
     * @return array{min: int, max: int}|null
     */
    public function transitDays(int $zoneId, ?string $carrierCode = null): ?array
    {
        $carriers = DB::table('shipping_carrier_zones as z')->join('shipping_carriers as c', 'c.id', '=', 'z.carrier_id')
            ->where('z.zone_id', $zoneId)->where('z.is_active', true)->where('c.is_active', true);

        if ($carrierCode !== null && (clone $carriers)->where('c.code_key', $carrierCode)->exists()) {
            $carriers->where('c.code_key', $carrierCode);
        }

        $transit = $carriers->selectRaw('MIN(z.transit_min_days) as min_days, MAX(z.transit_max_days) as max_days')->first();

        return $transit === null || $transit->min_days === null ? null : ['min' => (int) $transit->min_days, 'max' => (int) $transit->max_days];
    }
}
