<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Data\Promotions\CartBasis;
use App\Data\Promotions\CouponDiscount;
use App\Data\Promotions\EligibilityContext;
use App\Data\Promotions\PromotionCandidate;
use App\Data\Promotions\PromotionRequest;
use App\Enums\PromotionKind;
use App\Enums\PromotionPriceBasis;
use App\Enums\PromotionStatus;
use App\Exceptions\Promotions\CouponException;
use App\Services\Offers\OfferPromotionScope;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Which promotions a cart qualifies for (a typed code and the automatic campaigns) and their redemption with the order (SMK-02,
 * SMK-03). Codes are ASCII A-Z, 0-9 and "-", stored upper case. Usage is claimed with a conditional update, so two buyers racing
 * for the last use cannot both win. How qualified promotions combine and what they take off is the {@see CampaignResolver}'s.
 */
final readonly class CouponService
{
    public function __construct(
        private CampaignCurrency $currency,
        private PromotionCalculator $calculator,
        private PromotionTargeting $targeting,
        private PromotionEligibility $eligibility,
        private OfferPromotionScope $offerScope,
        private PromotionUsage $usage,
        private CampaignResolver $resolver,
    ) {}

    public function normalize(string $code): string
    {
        return CouponCodeNormalizer::normalize($code);
    }

    /**
     * What a code takes off the cart on its own.
     *
     * @throws CouponException
     */
    public function check(string $code, CartBasis $basis, string $currencyCode, string $customerKey, ?CartBasis $retailBasis = null, ?EligibilityContext $context = null): CouponDiscount
    {
        $candidate = $this->candidate($code, new PromotionRequest($basis, $currencyCode, $customerKey, $retailBasis, $context));

        return $this->resolver->alone($candidate) ?? throw CouponException::minimumNotReached();
    }

    /**
     * @throws CouponException
     */
    public function candidate(string $code, PromotionRequest $request): PromotionCandidate
    {
        $key = $this->normalize($code);

        if (! CouponCodeNormalizer::isWellFormed($key)) {
            throw CouponException::unknown();
        }

        $row = DB::table('promotion_codes as c')->join('promotions as p', 'p.id', '=', 'c.promotion_id')->where('c.code_key', $key)
            ->first(['p.*', 'c.id as code_id', 'c.is_active as code_active', 'c.usage_limit as code_usage_limit', 'c.usage_count as code_usage_count']);

        if ($row === null || $row->kind !== PromotionKind::Code->value) {
            throw CouponException::unknown();
        }

        if (! $row->code_active || $row->status !== PromotionStatus::Active->value) {
            throw CouponException::notActive();
        }

        if (! $this->inWindow($row)) {
            throw CouponException::expired();
        }

        if (($row->usage_limit !== null && (int) $row->usage_count >= (int) $row->usage_limit) || ($row->code_usage_limit !== null && (int) $row->code_usage_count >= (int) $row->code_usage_limit)) {
            throw CouponException::usedUp();
        }

        if ($row->per_customer_limit !== null && $this->usage->usesOf((int) $row->id, $request->customerKey, $request->buyerKeys()) >= (int) $row->per_customer_limit) {
            throw CouponException::alreadyUsedByYou();
        }

        // A code that names an audience the buyer is not in looks like any unknown code: it never says who it is meant for.
        if (! $this->eligibility->allows((int) $row->id, $request->context, (bool) $row->members_only)) {
            throw CouponException::unknown();
        }

        $rule = $this->currency->ruleFor($row, $request->currencyCode, $request->rate) ?? throw CouponException::currency();
        $retailOnly = $this->usesRetailBasis($rule, $request->retailBasis);
        $reached = $this->measure($rule, $retailOnly && $request->retailBasis instanceof CartBasis ? $request->retailBasis : $request->basis);
        $discount = $this->calculator->discount($rule, $reached);
        $freeShipping = $rule->discount_type === 'free_shipping';

        if (! $freeShipping && $discount === 0 && $retailOnly && $this->calculator->discount($rule, $this->measure($rule, $request->basis)) > 0) {
            throw CouponException::dealerPrices();
        }

        if (! $this->calculator->qualifies($rule, $reached) || (! $freeShipping && $discount === 0)) {
            throw CouponException::minimumNotReached($row->min_subtotal_minor === null ? null : (int) $row->min_subtotal_minor);
        }

        if ($freeShipping && ! $this->carrierAllowed($rule, $request->carrierCode)) {
            throw CouponException::carrier();
        }

        return $this->candidateOf($rule, $reached, $retailOnly, $request->carrierCode, (int) $row->code_id, $key);
    }

    /**
     * Every running automatic promotion this cart qualifies for. Automatic promotions need no code; they respect their window,
     * status, scope, requirements, audience, currency and usage limits like a code does.
     *
     * @return list<PromotionCandidate>
     */
    public function automaticCandidates(PromotionRequest $request): array
    {
        $candidates = [];

        foreach (DB::table('promotions')->where('kind', PromotionKind::Automatic->value)->where('status', PromotionStatus::Active->value)->orderBy('id')->get() as $row) {
            if (! $this->inWindow($row) || ($row->usage_limit !== null && (int) $row->usage_count >= (int) $row->usage_limit)) {
                continue;
            }

            $rule = $this->currency->ruleFor($row, $request->currencyCode, $request->rate);

            if (! $rule instanceof stdClass || ! $this->eligibility->allows((int) $rule->id, $request->context, (bool) $rule->members_only)
                || ($rule->per_customer_limit !== null && $this->usage->usesOf((int) $rule->id, $request->customerKey, $request->buyerKeys()) >= (int) $rule->per_customer_limit)) {
                continue;
            }

            $retailOnly = $this->usesRetailBasis($rule, $request->retailBasis);
            $reached = $this->measure($rule, $retailOnly && $request->retailBasis instanceof CartBasis ? $request->retailBasis : $request->basis);
            $freeShipping = $rule->discount_type === 'free_shipping' && $this->carrierAllowed($rule, $request->carrierCode);

            if (! $this->calculator->qualifies($rule, $reached) || (! $freeShipping && $this->calculator->discount($rule, $reached) === 0)) {
                continue;
            }

            $candidates[] = $this->candidateOf($rule, $reached, $retailOnly, $request->carrierCode);
        }

        return $candidates;
    }

    /**
     * The single most favourable automatic promotion for this cart, or null.
     */
    public function bestAutomatic(CartBasis $basis, string $currencyCode, string $customerKey, int $shippingMinor = 0, ?CartBasis $retailBasis = null, ?EligibilityContext $context = null): ?CouponDiscount
    {
        $best = null;

        foreach ($this->automaticCandidates(new PromotionRequest($basis, $currencyCode, $customerKey, $retailBasis, $context)) as $candidate) {
            $discount = $this->resolver->alone($candidate);

            if ($discount instanceof CouponDiscount && (! $best instanceof CouponDiscount || $discount->discountMinor + ($discount->freeShipping ? $shippingMinor : 0) > $best->discountMinor + ($best->freeShipping ? $shippingMinor : 0))) {
                $best = $discount;
            }
        }

        return $best;
    }

    /**
     * Claims one use and records it; the value is the line discount, or the waived shipping for a free-shipping promotion. Call inside the order transaction.
     *
     * @param  list<string>  $buyerKeys
     *
     * @throws CouponException
     */
    public function redeem(CouponDiscount $coupon, int $orderId, string $customerKey, int $valueMinor, array $buyerKeys = []): void
    {
        $this->redeemAll([['coupon' => $coupon, 'value_minor' => $valueMinor]], $orderId, $customerKey, $buyerKeys);
    }

    /**
     * Claims every promotion of an order in the global lock order (DBA-17): first the single-use codes, then the promotion counters,
     * each group by ascending id, and only then the redemption rows. Call inside the order transaction.
     *
     * @param  list<array{coupon: CouponDiscount, value_minor: int}>  $redemptions
     * @param  list<string>  $buyerKeys
     *
     * @throws CouponException
     */
    public function redeemAll(array $redemptions, int $orderId, string $customerKey, array $buyerKeys = []): void
    {
        $coupons = array_column($redemptions, 'coupon');

        $codeIds = array_values(array_filter(array_map(static fn (CouponDiscount $coupon): ?int => $coupon->codeId, $coupons)));
        sort($codeIds);

        // A single-use code of a bulk batch has its own limit.
        foreach ($codeIds as $codeId) {
            if (DB::table('promotion_codes')->where('id', $codeId)->where($this->usageLeft(...))->increment('usage_count') !== 1) {
                throw CouponException::usedUpAtRedemption();
            }
        }

        $promotionIds = array_map(static fn (CouponDiscount $coupon): int => $coupon->promotionId, $coupons);
        sort($promotionIds);

        foreach ($promotionIds as $promotionId) {
            if (DB::table('promotions')->where('id', $promotionId)->where($this->usageLeft(...))->increment('usage_count', 1, ['updated_at' => now()]) !== 1) {
                throw CouponException::usedUpAtRedemption();
            }
        }

        foreach ($redemptions as $redemption) {
            $this->record($redemption['coupon'], $orderId, $customerKey, $redemption['value_minor'], $buyerKeys);
        }
    }

    private function usageLeft(Builder $query): void
    {
        $query->whereNull('usage_limit')->orWhereColumn('usage_count', '<', 'usage_limit');
    }

    /**
     * @param  list<string>  $buyerKeys
     *
     * @throws CouponException
     */
    private function record(CouponDiscount $coupon, int $orderId, string $customerKey, int $valueMinor, array $buyerKeys): void
    {
        // The claim above holds the promotion's row until the order transaction ends, so this count cannot race another order of the same buyer.
        $perCustomer = DB::table('promotions')->where('id', $coupon->promotionId)->value('per_customer_limit');

        if ($perCustomer !== null && $this->usage->usesOf($coupon->promotionId, $customerKey, $buyerKeys) >= (int) $perCustomer) {
            throw CouponException::alreadyUsedByYou();
        }

        DB::table('promotion_redemptions')->insert([
            'promotion_id' => $coupon->promotionId, 'promotion_code_id' => $coupon->codeId, 'order_id' => $orderId,
            'customer_key' => $customerKey, 'discount_minor' => $valueMinor, 'created_at' => now(),
        ]);
    }

    private function candidateOf(stdClass $rule, CartBasis $reached, bool $retailOnly, ?string $carrierCode, ?int $codeId = null, ?string $codeKey = null): PromotionCandidate
    {
        return new PromotionCandidate(
            rule: $rule,
            level: PromotionLevels::of($rule),
            reached: $reached,
            combinable: (bool) $rule->is_combinable,
            freeShipping: $rule->discount_type === 'free_shipping' && $this->carrierAllowed($rule, $carrierCode),
            retailLinesOnly: $retailOnly,
            targeted: $this->targeting->hasTargets((int) $rule->id),
            includesDiscounted: (bool) ($rule->includes_discounted_products ?? true),
            priceBasis: PromotionPriceBasis::tryFrom((string) ($rule->price_basis ?? '')) ?? PromotionPriceBasis::ListPrice,
            codeId: $codeId,
            codeKey: $codeKey,
        );
    }

    private function inWindow(stdClass $row): bool
    {
        return ($row->starts_at === null || ! now()->lessThan((string) $row->starts_at)) && ($row->ends_at === null || now()->lessThan((string) $row->ends_at));
    }

    /**
     * A free shipping campaign may name the carriers it covers (KMP-58); before a carrier is chosen it is not ruled out.
     */
    private function carrierAllowed(stdClass $rule, ?string $carrierCode): bool
    {
        $carriers = json_decode((string) ($rule->free_shipping_carriers ?? ''), true);

        return ! is_array($carriers) || $carriers === [] || $carrierCode === null || in_array($carrierCode, $carriers, true);
    }

    /**
     * A promotion that does not combine with the dealer discount is measured on the lines without one (B2B-16).
     */
    private function usesRetailBasis(stdClass $row, ?CartBasis $retailBasis): bool
    {
        return $retailBasis instanceof CartBasis && ! (bool) $row->is_combinable_with_group_discount;
    }

    /**
     * The lines a promotion reaches: service lines only when it includes them (KMP-09), then its product targets; an offer's own
     * discount also needs the offer's trigger in the cart (KMP-43).
     */
    private function measure(stdClass $row, CartBasis $basis): CartBasis
    {
        $lines = (bool) ($row->includes_services ?? false) ? $basis : $basis->withoutServices();
        $targeted = $this->targeting->restrict((int) $row->id, $lines);

        return ($row->offer_id ?? null) === null ? $targeted : $this->offerScope->restrict((int) $row->offer_id, $basis, $targeted);
    }
}
