<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Data\Pricing\PriceBreakdown;
use App\Models\Product;
use App\Services\Catalog\DimensionParser;
use App\Services\Localization\MoneyFormatter;

/**
 * The words around the wizard's price: the size-rounding notice, VAT, the currency notice and the made-to-measure withdrawal exception.
 */
final readonly class WizardPriceNotices
{
    public function __construct(
        private PriceDisplay $display,
        private DimensionParser $parser,
        private MoneyFormatter $formatter,
    ) {}

    /**
     * "Your size was priced as X × Y cm" when the entered size was rounded up to the size step; null otherwise.
     */
    public function sizeRounded(PriceBreakdown $breakdown, ?int $widthMm, ?int $heightMm): ?string
    {
        if (! $breakdown->isSizeRounded($widthMm, $heightMm)) {
            return null;
        }

        $separator = $this->formatter->decimalSeparator(app()->getLocale());

        return (string) __('store.wizard.size_rounded', [
            'width' => $this->parser->toCentimetreText((int) $breakdown->billedWidthMm, $separator),
            'height' => $this->parser->toCentimetreText((int) $breakdown->billedHeightMm, $separator),
        ]);
    }

    /**
     * VAT included on the home market, the currency notice while the zone's own currency has no rate (BLG-14a), and the made-to-measure
     * withdrawal exception (FYT-44, KAT-35).
     *
     * @return list<string>
     */
    public function for(Product $product): array
    {
        $notices = [];
        $zone = $this->display->zone();
        $label = $this->display->label($zone, $product);

        if ($label !== null) {
            $notices[] = $label;
        }

        if ($this->display->currencyUnavailable($zone)) {
            $notices[] = (string) __('currency.shown_in_base', ['currency' => $this->display->currencyCode($zone)]);
        }

        if ($product->type->isWithdrawalExempt()) {
            $notices[] = (string) __('store.wizard.withdrawal_exempt');
        }

        return $notices;
    }
}
