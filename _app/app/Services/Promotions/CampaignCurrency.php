<?php

declare(strict_types=1);

namespace App\Services\Promotions;

use App\Enums\PromotionFxMode;
use App\Models\FxRate;
use App\Services\Regions\BaseCurrency;
use App\Services\Regions\FxConverter;
use App\Settings\RegionSettings;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * A promotion's rule in the currency of the cart (KMP-05, KMP-12, SMK-14). Base currency carts use the stored amounts. Another
 * currency is reached only when the campaign says how: with amounts typed per currency (`promotion_amounts`), or by converting the
 * base amounts with the order's exchange rate and margin. Otherwise the promotion does not apply to that cart.
 */
final readonly class CampaignCurrency
{
    public function __construct(private BaseCurrency $baseCurrency, private FxConverter $converter, private RegionSettings $regions) {}

    public function ruleFor(stdClass $rule, string $currencyCode, ?FxRate $rate): ?stdClass
    {
        if ($this->baseCurrency->is($currencyCode)) {
            return $rule;
        }

        return match (PromotionFxMode::tryFrom((string) ($rule->fixed_amount_fx_mode ?? ''))) {
            PromotionFxMode::Explicit => $this->typed($rule, $currencyCode),
            PromotionFxMode::ConvertFromBase => $rate instanceof FxRate ? $this->converted($rule, $currencyCode, $rate) : null,
            null => null,
        };
    }

    private function typed(stdClass $rule, string $currencyCode): ?stdClass
    {
        $amounts = DB::table('promotion_amounts')->where('promotion_id', $rule->id)->where('currency_code', $currencyCode)->first();

        // A tier measured by amount has no typed thresholds in another currency.
        if ($amounts === null || ($rule->discount_type === 'fixed_amount' && $amounts->amount_minor === null) || ((bool) $rule->is_tiered && $rule->tier_basis === 'amount')) {
            return null;
        }

        $typed = clone $rule;
        $typed->fixed_amount_minor = $amounts->amount_minor;
        $typed->min_subtotal_minor = $amounts->min_subtotal_minor;
        $typed->max_subtotal_minor = $amounts->max_subtotal_minor;

        return $typed;
    }

    private function converted(stdClass $rule, string $currencyCode, FxRate $rate): stdClass
    {
        $convert = fn (mixed $minor): ?int => $minor === null ? null : $this->converter->convert((int) $minor, $currencyCode, $rate, $this->regions->fx_margin_basis_points);
        $converted = clone $rule;
        $converted->fixed_amount_minor = $convert($rule->fixed_amount_minor);
        $converted->min_subtotal_minor = $convert($rule->min_subtotal_minor);
        $converted->max_subtotal_minor = $convert($rule->max_subtotal_minor);

        if ((bool) $rule->is_tiered && $rule->tier_basis === 'amount') {
            $converted->tiers = array_values(DB::table('promotion_tiers')->where('promotion_id', $rule->id)->orderByDesc('threshold_value')->get()
                ->map(fn (stdClass $tier): array => ['threshold' => (int) $convert($tier->threshold_value), 'discount_bp' => (int) $tier->discount_bp])->all());
        }

        return $converted;
    }
}
