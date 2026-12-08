<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\PriceVatDisplay;
use App\Enums\RoundingMode;
use App\Models\Cart;
use App\Models\Product;
use App\Models\Zone;
use App\Services\Cache\RequestMemo;
use App\Services\Localization\MoneyFormatter;
use App\Services\Regions\CountryZones;
use App\Services\Regions\RegionEstimator;
use App\Services\Regions\TaxCalculator;
use App\Services\Regions\ZoneCurrency;
use App\Settings\TaxSettings;
use App\ValueObjects\Money;
use LogicException;

/**
 * How a price is shown to the visitor, driven by settings and the zone, never by the page (BLG-29, FYT-44, TCB-09): the zone says
 * whether its prices include VAT, `tax.show_vat_notice` says whether the words are printed, and the VAT mode (`domestic`, `exempt`,
 * `custom`) picks the words. The engine always stores net prices; a price that includes VAT is net plus the VAT of that product in
 * that zone (or, for a price typed with the home VAT, exactly the typed amount at the home rate, spec 062). While the VAT of a zone is not decided yet (Q-15) nothing can be added, so the net price is shown without any claim.
 *
 * Amounts come in as base currency net (the catalogue) and go out in the currency of the zone (BLG-12): `shown` and `gross` convert
 * net and VAT one by one with the stored rate and the margin, exactly as the order stores them, so the product page, the card, the
 * wizard, the cart, the JSON-LD and the feed print the figure the order will carry (AC-SEO-PRICE-01).
 */
final readonly class PriceDisplay
{
    private const int PROBE_NET_MINOR = 100;

    /** Large enough that a rate with decimals survives the rounding of a probe. */
    private const int RATE_PROBE_MINOR = 1_000_000;

    public function __construct(private TaxCalculator $taxes, private TaxSettings $settings, private RegionEstimator $estimator, private CountryZones $zones, private ZoneCurrency $currency, private PriceEntry $entry, private RequestMemo $memo, private ProductVatDisplays $productDisplays, private MoneyFormatter $formatter) {}

    /**
     * The zone a visitor sees prices in: the cart's own zone, else the estimated one (chosen region, saved address, CDN country,
     * default country; BLG-06); null when the shop has no zones yet.
     */
    public function zone(?Cart $cart = null): ?Zone
    {
        $id = $cart instanceof Cart ? (int) $cart->getAttribute('zone_id') : 0;

        return $id > 0 ? $this->zones->byId($id) : ($this->estimator->zone() ?? $this->zones->home());
    }

    /**
     * Whether prices are shown with VAT in them: the zone is set so, or the product says so for itself, and the zone charges VAT
     * at all. Without a product (the cart and the checkout, whose rows must add up) the zone alone decides.
     */
    public function includesTax(?Zone $zone, ?Product $product = null): bool
    {
        if (! $zone instanceof Zone || $zone->tax_mode === 'exempt') {
            return false;
        }

        $own = $product instanceof Product ? $this->productDisplays->of($product->id) : null;

        return $own instanceof PriceVatDisplay ? $own === PriceVatDisplay::Included : $zone->prices_include_tax;
    }

    /**
     * VAT of one base currency net amount for a product in a zone, in the base currency; null while the zone's VAT is undecided
     * or has no valid rule. `$enteredMinor` is the typed amount with the home VAT (spec 062), null when prices are typed net.
     */
    public function taxOf(int $netMinor, Product $product, ?Zone $zone, ?int $enteredMinor = null): ?int
    {
        if (! $zone instanceof Zone) {
            return null;
        }

        try {
            $homeRate = $enteredMinor === null ? null : $this->entry->homeRate($product);

            return $this->taxes->forLine($netMinor, $enteredMinor, $product, $zone, now(), $homeRate)->taxMinor;
        } catch (LogicException) {
            return null;
        }
    }

    /**
     * The amount to print for a base currency net amount, in the zone's currency: with VAT added when the zone shows prices that way.
     */
    public function shown(int $netMinor, Product $product, ?Zone $zone, ?int $enteredMinor = null, bool $ownDisplay = true): int
    {
        return $this->currency->convert($netMinor, $zone) + ($this->includesTax($zone, $ownDisplay ? $product : null) ? $this->shownTaxOf($netMinor, $product, $zone, $enteredMinor) : 0);
    }

    /**
     * What the customer pays for a base currency net amount, in the zone's currency and always with VAT (the checkout total).
     */
    public function gross(int $netMinor, Product $product, ?Zone $zone, ?int $enteredMinor = null): int
    {
        return $this->currency->convert($netMinor, $zone) + $this->shownTaxOf($netMinor, $product, $zone, $enteredMinor);
    }

    /**
     * VAT of one base currency net amount in the zone's currency; 0 while the zone's VAT is undecided.
     */
    public function shownTaxOf(int $netMinor, Product $product, ?Zone $zone, ?int $enteredMinor = null): int
    {
        return $this->currency->convert($this->taxOf($netMinor, $product, $zone, $enteredMinor) ?? 0, $zone);
    }

    /**
     * An amount already in the zone's shown currency (what `shown` and `gross` return) as Money, ready for the formatter.
     */
    public function money(int $shownMinor, ?Zone $zone): Money
    {
        return $this->currency->money($shownMinor, $zone);
    }

    /**
     * The currency code the zone's prices are printed in right now (the base currency while a foreign zone has no rate at all).
     */
    public function currencyCode(?Zone $zone): string
    {
        return $this->currency->code($zone);
    }

    /**
     * Whether the visitor must be told that the zone's own currency cannot be shown now (BLG-14a).
     */
    public function currencyUnavailable(?Zone $zone): bool
    {
        return $this->currency->isUnavailable($zone);
    }

    /**
     * The VAT words under a price on a product card (TCB-09): "+ VAT" or "excl. VAT" whenever that is how the card's price is
     * listed (the product's own choice first), and the all-included words only under the domestic rule. A custom zone with
     * VAT in its prices stays silent on cards, because its rate can differ per product; the product page states each one.
     */
    public function cardLabel(?int $productId = null): ?string
    {
        $own = $productId === null ? null : $this->productDisplays->of($productId);

        // Cards with the same choice share one answer, so a grid works the zone out once.
        return $this->memo->remember('price-card-label:'.app()->getLocale().':'.($own->value ?? 'zone'), function () use ($own): ?string {
            $zone = $this->zone();

            if (! $zone instanceof Zone || ! $this->settings->show_vat_notice || ! $this->settings->show_vat_notice_in_catalog || $zone->tax_mode === null) {
                return null;
            }

            if ($zone->tax_mode === 'exempt') {
                return (string) __('store.tax.excluded');
            }

            if (! ($own instanceof PriceVatDisplay ? $own === PriceVatDisplay::Included : $zone->prices_include_tax)) {
                return (string) __('store.tax.plus');
            }

            return $zone->tax_mode === 'domestic' ? (string) __('store.tax.included_all') : null;
        });
    }

    /**
     * The amount with VAT that stands beside a price listed without it (spec 070): only while the words next to the price say
     * "+ VAT", so the shopper reads what is paid without working it out. Null otherwise or while the VAT is undecided.
     *
     * @param  Money  $net  the listed amount, in the zone's currency
     */
    public function grossNote(?Zone $zone, Product $product, Money $net, bool $ownDisplay = true): ?string
    {
        if (! $this->settings->show_gross_beside_net || $this->label($zone, $product, $ownDisplay) !== (string) __('store.tax.plus')) {
            return null;
        }

        $tax = $this->taxOf(self::RATE_PROBE_MINOR, $product, $zone);

        if ($tax === null || $tax === 0) {
            return null;
        }

        $gross = $net->multiplyByRatio(self::RATE_PROBE_MINOR + $tax, self::RATE_PROBE_MINOR, RoundingMode::HalfUp);

        return (string) __('store.tax.gross', ['amount' => $this->formatter->format($gross, app()->getLocale())]);
    }

    /**
     * The VAT line under the price on a card: the words of cardLabel() and, beside "+ VAT", the amount with VAT.
     */
    public function cardLine(?int $productId, Money $price): ?string
    {
        $label = $this->cardLabel($productId);
        $taxClass = $productId === null ? null : $this->productDisplays->taxClassOf($productId);

        if ($label === null || $productId === null || $taxClass === null) {
            return $label;
        }

        // Only the id and the tax class decide a VAT rate; the card carries no model.
        $product = (new Product)->forceFill(['id' => $productId, 'tax_class_id' => $taxClass]);
        $gross = $this->grossNote($this->zone(), $product, $price);

        return $gross === null ? $label : $label.' · '.$gross;
    }

    /**
     * The words next to a price: null when the notice is switched off or the zone's VAT is not decided for this product.
     */
    public function label(?Zone $zone, Product $product, bool $ownDisplay = true): ?string
    {
        // `$ownDisplay` marks a catalogue surface; the cart passes false and keeps its words whatever the catalogue switch says.
        if (! $zone instanceof Zone || ! $this->settings->show_vat_notice || ($ownDisplay && ! $this->settings->show_vat_notice_in_catalog) || $zone->tax_mode === null) {
            return null;
        }

        if ($this->taxes->modeFor($product, $zone) !== 'exempt' && $this->taxOf(self::PROBE_NET_MINOR, $product, $zone) === null) {
            return null;
        }

        // The product's own override decides the words: an exempt product says "excl. VAT" even in a zone that includes it (BLG-29).
        $mode = $this->taxes->modeFor($product, $zone);

        if ($mode === 'exempt') {
            return (string) __('store.tax.excluded');
        }

        $own = $ownDisplay ? $this->productDisplays->of($product->id) : null;

        if (! ($own instanceof PriceVatDisplay ? $own === PriceVatDisplay::Included : $zone->prices_include_tax)) {
            return (string) __('store.tax.plus');
        }

        return (string) __($mode === 'domestic' ? 'store.tax.included_all' : 'store.tax.included');
    }
}
