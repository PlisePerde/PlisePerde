<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Services\Localization\ShopClock;
use App\Services\Pricing\MoneyRounding;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * Material cost by moving weighted average (Q-51 proposal, SAT-26, SAT-27): every priced receipt blends its unit cost into the
 * material's cost by quantity. Costs are TRY minor units per base unit multiplied by SCALE, so sub-kuruş unit costs stay exact
 * enough for sums (a rod costing 0,192 kuruş per mm is stored as 192000). A receipt without a price leaves the average alone.
 */
final readonly class MaterialCosting
{
    public const int SCALE = 1_000_000;

    public function __construct(private BaseCurrency $baseCurrency, private PurchaseFxRate $rates, private MoneyRounding $rounding, private ShopClock $clock) {}

    /**
     * Prices one receipt line in TRY at the receipt-day rate; the returned fields are copied onto the receipt line (SAT-28).
     *
     * @return array{unit_price_minor: int, price_unit_qty: int, currency_code: string, fx_rate_numerator: int, fx_rate_denominator: int, fx_rate_kind: string|null, fx_pivot_currency: string|null, cost_numerator_minor: int, fx_rate_date: string|null, is_fx_rate_stale: bool}
     */
    public function priceLine(int $unitPriceMinor, int $priceUnitQty, string $currency): array
    {
        $rate = $this->rates->for($currency);
        $shift = $this->exponent($this->baseCurrency->code()) - $this->exponent($currency);
        $factor = bcpow('10', (string) abs($shift), 0);
        $numerator = bcmul(bcmul(bcmul((string) $unitPriceMinor, (string) $rate['numerator'], 0), (string) self::SCALE, 0), $shift >= 0 ? $factor : '1', 0);
        $denominator = bcmul(bcmul((string) $priceUnitQty, (string) $rate['denominator'], 0), $shift >= 0 ? '1' : $factor, 0);

        return [
            'unit_price_minor' => $unitPriceMinor, 'price_unit_qty' => $priceUnitQty, 'currency_code' => $currency,
            'fx_rate_numerator' => $rate['numerator'], 'fx_rate_denominator' => $rate['denominator'],
            'fx_rate_kind' => $rate['kind'], 'fx_pivot_currency' => $rate['pivot'],
            'cost_numerator_minor' => $this->rounding->ratio($numerator, $denominator),
            // No rate of the receipt day: the latest published one is used and the line says so (SAT-28).
            'fx_rate_date' => $rate['rate_date'],
            'is_fx_rate_stale' => $rate['rate_date'] !== null && $rate['rate_date'] < $this->clock->now()->toDateString(),
        ];
    }

    /**
     * Takes a reversed receipt quantity back out of the average (SAT-21). With nothing left, or when the remainder would be
     * negative because stock moved at other prices since, the average stays as it is.
     */
    public function unblend(int $materialId, int $onHandBefore, int $quantity, int $receiptCost): void
    {
        $current = DB::table('materials')->where('id', $materialId)->value('cost_numerator_minor');

        if ($current === null || $onHandBefore <= $quantity) {
            return;
        }

        $value = bcsub(bcmul((string) $onHandBefore, (string) (int) $current, 0), bcmul((string) $quantity, (string) $receiptCost, 0), 0);

        if (bccomp($value, '0', 0) > 0) {
            DB::table('materials')->where('id', $materialId)->update(['cost_numerator_minor' => $this->rounding->ratio($value, (string) ($onHandBefore - $quantity)), 'updated_at' => now()]);
        }
    }

    /**
     * Blends a received quantity into the material's average cost; call it before the stock is added.
     */
    public function blend(int $materialId, int $onHandBefore, int $quantity, int $receiptCost): void
    {
        $current = DB::table('materials')->where('id', $materialId)->value('cost_numerator_minor');
        $blended = $current === null || $onHandBefore <= 0
            ? $receiptCost
            : $this->rounding->ratio(bcadd(bcmul((string) $onHandBefore, (string) (int) $current, 0), bcmul((string) $quantity, (string) $receiptCost, 0), 0), (string) ($onHandBefore + $quantity));

        DB::table('materials')->where('id', $materialId)->update(['cost_numerator_minor' => $blended, 'cost_denominator' => self::SCALE, 'updated_at' => now()]);
    }

    private function exponent(string $currency): int
    {
        return (int) DB::table('currencies')->where('code', $currency)->value('exponent');
    }
}
