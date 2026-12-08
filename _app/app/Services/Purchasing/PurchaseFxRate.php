<?php

declare(strict_types=1);

namespace App\Services\Purchasing;

use App\Exceptions\Purchasing\PurchasingException;
use App\Services\Regions\BaseCurrency;
use Illuminate\Support\Facades\DB;

/**
 * The exchange rate a foreign-currency purchase is converted with (Q-52, SAT-28): the newest TCMB selling rate of the currency;
 * USD and EUR use their own rate, any other currency is priced through USD (its TRY rate over the USD rate is the same number
 * as its own TRY rate, so the pivot is recorded on the receipt while the stored rate stays the currency's own).
 */
final readonly class PurchaseFxRate
{
    public function __construct(private BaseCurrency $baseCurrency) {}

    private const array DIRECT = ['USD', 'EUR'];

    /**
     * @return array{numerator: int, denominator: int, kind: string|null, pivot: string|null, rate_date: string|null} 1 unit of the currency = numerator / denominator TRY
     */
    public function for(string $currency): array
    {
        $kind = config()->string('fx.default_rate_kind');

        if ($currency === $this->baseCurrency->code()) {
            return ['numerator' => 1, 'denominator' => 1, 'kind' => null, 'pivot' => null, 'rate_date' => null];
        }

        $rate = DB::table('fx_rates')->where('base_currency_code', $currency)->where('quote_currency_code', $this->baseCurrency->code())
            ->where('rate_kind', $kind)->where('is_stale', false)->orderByDesc('rate_date')->orderByDesc('id')->first();

        if ($rate === null) {
            throw PurchasingException::noExchangeRate($currency);
        }

        return [
            'numerator' => (int) $rate->rate_numerator, 'denominator' => (int) $rate->rate_denominator, 'kind' => $kind,
            'pivot' => in_array($currency, self::DIRECT, true) ? null : 'USD',
            'rate_date' => substr((string) $rate->rate_date, 0, 10),
        ];
    }
}
