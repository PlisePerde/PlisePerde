<?php

declare(strict_types=1);

namespace App\Services\Regions;

use App\Contracts\ExchangeRateProvider;
use App\Data\Regions\ExchangeRateQuote;
use App\Exceptions\Regions\FxProviderException;

/**
 * Rates held in memory for local work and tests; no network (TDA-07).
 */
final class FakeExchangeRateProvider implements ExchangeRateProvider
{
    /** @var array<string, ExchangeRateQuote> keyed by "CURRENCY:kind" */
    public array $quotes = [];

    public bool $fails = false;

    /** How many times the source was asked (tests assert that a visitor does not trigger a read per request). */
    public int $reads = 0;

    public function latest(string $currency, string $kind): ?ExchangeRateQuote
    {
        $this->reads++;

        if ($this->fails) {
            throw FxProviderException::unreachable('fake source is down');
        }

        return $this->quotes[$currency.':'.$kind] ?? null;
    }
}
