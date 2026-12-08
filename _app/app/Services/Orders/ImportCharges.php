<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\ImportChargesPayer;
use App\Services\Payments\DomesticZones;
use App\Settings\LegalSettings;

/**
 * What an order delivered abroad says about customs duties and import taxes, before it is placed and in its summary
 * (delivery policy, "Uluslararası teslimat"). A domestic delivery has no import and says nothing.
 */
final readonly class ImportCharges
{
    public function __construct(private DomesticZones $zones, private LegalSettings $legal) {}

    public function payerFor(?int $zoneId): ?ImportChargesPayer
    {
        if ($zoneId === null || $this->zones->isDomestic($zoneId)) {
            return null;
        }

        // An unreadable value falls back to the wording that promises the buyer nothing the shop did not decide.
        return ImportChargesPayer::tryFrom($this->legal->import_charges_payer) ?? ImportChargesPayer::Customer;
    }

    public function notice(?ImportChargesPayer $payer, string $locale): ?string
    {
        return $payer instanceof ImportChargesPayer ? (string) __('consumer_rights.import_charges.'.$payer->value, [], $locale) : null;
    }
}
