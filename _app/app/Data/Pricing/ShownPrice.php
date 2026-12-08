<?php

declare(strict_types=1);

namespace App\Data\Pricing;

/**
 * The one price a visitor is shown for a product (minor units of the zone's shown currency, in the zone's VAT display): the page, the cards, the JSON-LD and
 * The one price a visitor is shown for a product (minor units of the zone's shown currency, in the zone's VAT display): the page, the
 * cards, the JSON-LD and the feed all print exactly this. `netMinor` is the same unit price without VAT in the base currency and
 * `enteredMinor` the typed amount with VAT when the catalogue holds VAT-included amounts (spec 062; what shipping thresholds
 * compare). `compareAtMinor` is the honest struck-through "price before" (KMP-46…KMP-52) and `startsAt`/`endsAt` the window of the
 * sale (UTC, `Y-m-d H:i:s`), null when there is no sale or no supporting history.
 */
final readonly class ShownPrice
{
    public function __construct(public int $priceMinor, public int $netMinor, public ?int $compareAtMinor = null, public ?string $endsAt = null, public bool $onSale = false, public ?int $enteredMinor = null, public ?string $startsAt = null) {}

    /**
     * The same sale without a struck-through value (KMP-49: no comparable earlier price for this configuration).
     */
    public function withoutComparison(): self
    {
        return new self($this->priceMinor, $this->netMinor, null, $this->endsAt, $this->onSale, $this->enteredMinor, $this->startsAt);
    }

    /**
     * The unit price as typed in the catalogue (with VAT when VAT-included), else the net price: what money thresholds compare.
     */
    public function typedUnitMinor(): int
    {
        return $this->enteredMinor ?? $this->netMinor;
    }
}
