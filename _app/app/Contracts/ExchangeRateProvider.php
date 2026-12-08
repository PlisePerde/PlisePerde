<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Regions\ExchangeRateQuote;
use App\Exceptions\Regions\FxProviderException;

/**
 * A source of published exchange rates against the Turkish lira (BLG-14..BLG-19).
 */
interface ExchangeRateProvider
{
    /**
     * @param  string  $currency  the foreign currency, e.g. EUR
     * @param  string  $kind  one of forex_buying, forex_selling, banknote_buying, banknote_selling
     * @return ExchangeRateQuote|null the newest published rate; null when the source has none yet
     *
     * @throws FxProviderException when the source cannot be reached or answers unreadably
     */
    public function latest(string $currency, string $kind): ?ExchangeRateQuote;
}
