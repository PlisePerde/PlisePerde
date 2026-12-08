<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Data\Shipping\Parcel;

/**
 * A carrier driver whose API prices packages (KRG-16). The quoter asks it first and falls back to the rate table when it
 * has no answer or fails; it is called outside every database transaction (KRG-18).
 */
interface QuotesShipping
{
    /**
     * @param  list<Parcel>  $parcels
     * @return int|null the gross amount in minor units of the currency; null when the carrier gives no price
     */
    public function quote(array $parcels, string $countryCode, string $currencyCode): ?int;
}
