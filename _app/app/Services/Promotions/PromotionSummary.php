<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Models\Promotion;
use App\Services\Localization\MoneyFormatter;
use App\Services\Localization\ShopClock;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Number;

/**
 * What a coupon or campaign does, in the lines the confirmation of a start or a pause shows: the discount, what it applies to,
 * when, whether it combines and whether the change takes effect at once.
 */
final readonly class PromotionSummary
{
    public function __construct(private MoneyFormatter $money, private BaseCurrency $baseCurrency, private ShopClock $clock) {}

    /**
     * @return list<string>
     */
    public function lines(Promotion $promotion, bool $pausing): array
    {
        $targets = $promotion->targets()->count();
        $moment = fn (mixed $value): string => $value === null ? (string) __('promotion_summary.open_ended') : $this->clock->panelDateTime($value);

        return [
            (string) __('promotion_summary.discount', ['value' => $this->discount($promotion)]),
            $targets === 0 ? (string) __('promotion_summary.whole_shop') : (string) __('promotion_summary.targets', ['count' => $targets]),
            (string) __('promotion_summary.dates', ['from' => $moment($promotion->starts_at), 'until' => $moment($promotion->ends_at)]),
            (string) __($promotion->is_combinable ? 'promotion_summary.combinable' : 'promotion_summary.alone'),
            (string) __($this->effectKey($promotion, $pausing)),
        ];
    }

    private function discount(Promotion $promotion): string
    {
        if ($promotion->discount_bp !== null && $promotion->discount_bp > 0) {
            return (string) __('promotion_summary.percent', ['percent' => Number::format($promotion->discount_bp / 100, maxPrecision: 2, locale: app()->getLocale())]);
        }

        if ($promotion->fixed_amount_minor !== null) {
            return $this->money->formatMinor($promotion->fixed_amount_minor, $this->baseCurrency->code(), app()->getLocale());
        }

        return (string) __('admin.coupons.types.'.$promotion->discount_type);
    }

    private function effectKey(Promotion $promotion, bool $pausing): string
    {
        return match (true) {
            $pausing => 'promotion_summary.stops_now',
            $promotion->ends_at !== null && $promotion->ends_at->isPast() => 'promotion_summary.already_over',
            $promotion->starts_at !== null && $promotion->starts_at->isFuture() => 'promotion_summary.starts_later',
            default => 'promotion_summary.effective_now',
        };
    }
}
