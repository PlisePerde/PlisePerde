<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Models\FxRate;
use Illuminate\Support\Facades\DB;

/**
 * Per currency sold in: the stored rate prices are shown with now, how old it is and whether checkout is open with it (DD-03).
 */
final readonly class CurrentFxRates
{
    public function __construct(private NewestFxRate $rates, private BaseCurrency $baseCurrency) {}

    /**
     * @return list<array{currency: string, rate: FxRate|null, age_hours: int|null, checkout_open: bool}>
     */
    public function all(): array
    {
        $currencies = DB::table('zones')->where('is_active', true)->where('currency_code', '!=', $this->baseCurrency->code())->distinct()->orderBy('currency_code')->pluck('currency_code');

        return array_values($currencies->map(function (mixed $code): array {
            $usable = $this->rates->for((string) $code);
            $rate = $usable ?? $this->rates->newestOfAnyAge((string) $code);

            return ['currency' => (string) $code, 'rate' => $rate, 'age_hours' => $rate?->fetched_at === null ? null : (int) $rate->fetched_at->diffInHours(now()), 'checkout_open' => $usable instanceof FxRate];
        })->all());
    }

    /**
     * @return list<int> ids of the rates in use
     */
    public function idsInUse(): array
    {
        return array_values(array_filter(array_map(static fn (array $row): ?int => $row['rate']?->id, $this->all())));
    }
}
