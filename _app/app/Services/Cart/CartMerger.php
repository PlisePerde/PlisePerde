<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Data\Checkout\CartMergeResult;
use App\Enums\CartStatus;
use App\Exceptions\Cart\CartVersionConflictException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CustomerAddress;
use App\Models\Zone;
use App\Services\Regions\CountryZones;
use App\Services\Services\ServiceLines;
use App\Settings\CartSettings;
use App\Settings\PricingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Moves the guest cart into the member cart at sign-in (SPT-13…SPT-15) in one transaction: equal configurations add up to the line
 * limit, a sample set stays one line, the guest cart is closed, the member cart takes the zone of the member's default delivery address and every line is priced
 * again with the member's group. Both carts are locked in id order and updated on the version they were read with; a repeated merge
 * finds the guest cart closed and changes nothing.
 */
final readonly class CartMerger
{
    public function __construct(
        private CartRoot $root,
        private CartRepricer $repricer,
        private ServiceLines $serviceLines,
        private CountryZones $countryZones,
        private PricingSettings $pricingSettings,
        private CartSettings $settings,
        private CartRateMemory $rateMemory,
        private SampleSetLines $sampleSets,
    ) {}

    public function merge(Cart $guest, Cart $member): CartMergeResult
    {
        $capped = DB::transaction(function () use ($guest, $member): int {
            // Lowest id first, so two merges touching the same pair can never lock each other out (DBA-17).
            $locked = Cart::query()->whereKey([$guest->id, $member->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $source = $locked->get($guest->id);

            if (! $source instanceof Cart || $source->status !== CartStatus::Active || $source->id === $member->id) {
                return 0;
            }

            return $this->root->write($member, function (Cart $target) use ($source): int {
                $capped = $this->moveLines($source, $target);
                $this->sampleSets->join($target);
                $this->close($source, $target);
                $this->followDefaultAddress($target);
                $this->serviceLines->sync($target);
                $this->repricer->apply($target);
                $this->rateMemory->remember($target->id);

                return $capped;
            }, ['expires_at' => now()->addDays($this->settings->member_ttl_days)]);
        });

        $guest->refresh();
        $member->refresh();

        return new CartMergeResult($member, $capped);
    }

    private function moveLines(Cart $guest, Cart $member): int
    {
        $capped = 0;

        foreach (CartItem::query()->where('cart_id', $guest->id)->orderBy('id')->get() as $line) {
            $existing = CartItem::query()->where('cart_id', $member->id)->where('configuration_hash', $line->configuration_hash)->first();

            if (! $existing instanceof CartItem) {
                $line->update(['cart_id' => $member->id]);

                continue;
            }

            $sum = $existing->quantity + $line->quantity;
            $capped += $sum > $this->pricingSettings->max_quantity ? 1 : 0;
            $existing->update(['quantity' => min($sum, $this->pricingSettings->max_quantity)]);
            $line->delete();
        }

        if ($member->customer_note === null && $guest->customer_note !== null) {
            DB::table('carts')->where('id', $member->id)->update(['customer_note' => $guest->customer_note]);
        }

        return $capped;
    }

    private function close(Cart $guest, Cart $member): void
    {
        $closed = DB::table('carts')->where('id', $guest->id)->where('status', CartStatus::Active->value)->where('version', $guest->version)
            ->update(['status' => CartStatus::Merged->value, 'merged_into_cart_id' => $member->id, 'version' => $guest->version + 1, 'updated_at' => now()]);

        if ($closed !== 1) {
            throw new CartVersionConflictException('The guest cart changed while it was being merged.');
        }
    }

    /**
     * The member's saved default delivery address decides the zone and currency of the merged cart (SPT-14, BLG-06).
     */
    private function followDefaultAddress(Cart $member): void
    {
        $country = $member->user_id === null ? null : CustomerAddress::query()->where('user_id', $member->user_id)->whereNotNull('default_shipping_key')->value('country_code');
        $zone = is_string($country) ? $this->countryZones->activeZoneOf($country) : null;

        if ($zone instanceof Zone && $zone->id !== (int) $member->zone_id) {
            DB::table('carts')->where('id', $member->id)->update(['zone_id' => $zone->id, 'currency_code' => $zone->currency_code]);
            $member->zone_id = $zone->id;
            $member->currency_code = $zone->currency_code;
        }
    }
}
