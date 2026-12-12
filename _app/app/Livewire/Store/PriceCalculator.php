<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Pricing\PriceCalculatorQuote;
use App\Services\Pricing\PriceDisplay;
use App\Services\Pricing\WizardPriceLimiter;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The price calculator of the price calculator page (spec 087): the visitor picks a made-to-measure product and a size in centimetres and
 * reads the price the shop itself would ask. The product is the visitor's own choice; the quote service refuses any product that is
 * not published and priced. Nothing is added to a cart.
 */
final class PriceCalculator extends Component
{
    public ?int $productId = null;

    public string $widthCm = '';

    public string $heightCm = '';

    #[Locked]
    public ?int $shownMinor = null;

    #[Locked]
    public ?int $billedWidthMm = null;

    #[Locked]
    public ?int $billedHeightMm = null;

    #[Locked]
    public bool $invalid = false;

    public function calculate(PriceCalculatorQuote $calculator, WizardPriceLimiter $limiter): void
    {
        $this->reset(['shownMinor', 'billedWidthMm', 'billedHeightMm', 'invalid']);
        $this->validate(['productId' => ['required', 'integer'], 'widthCm' => ['required', 'integer', 'min:1', 'max:1000'], 'heightCm' => ['required', 'integer', 'min:1', 'max:1000']]);

        if (! $limiter->attempt((string) request()->ip(), session()->getId())) {
            $this->invalid = true;

            return;
        }

        $quote = $calculator->quote((int) $this->productId, (int) $this->widthCm, (int) $this->heightCm);

        if ($quote === null) {
            $this->invalid = true;

            return;
        }

        $this->shownMinor = $quote['shownMinor'];
        $this->billedWidthMm = $quote['billedWidthMm'];
        $this->billedHeightMm = $quote['billedHeightMm'];
    }

    public function render(PriceCalculatorQuote $calculator, PriceDisplay $display): View
    {
        return view('livewire.store.price-calculator', [
            'products' => $calculator->products(app()->getLocale()),
            'price' => $this->shownMinor === null ? null : $display->money($this->shownMinor, $display->zone()),
        ]);
    }
}
