<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use App\Data\Pricing\ValidConfiguration;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\Analytics\EcommerceEvents;
use App\Services\Customers\CustomerGroupContext;
use App\Services\Pricing\PricingService;
use Illuminate\Support\Facades\Auth;

/**
 * What every "add to cart" of the product page announces after the line is stored: the mini cart and counter update, the phone sheet
 * opens, the consented analytics event goes out and a toast says it worked (PWA-04, SHB-31).
 */
trait AnnouncesCartAddition
{
    private function announceCartAddition(Product $product, ValidConfiguration $configuration, CartItem $line): void
    {
        $this->dispatch('cart-updated');
        $this->dispatch('cart-line-added', line: $line->id, quantity: $configuration->quantity);
        $userId = Auth::id();
        $unitMinor = app(PricingService::class)->price($configuration, app(CustomerGroupContext::class)->groupIdForUser(is_int($userId) ? $userId : null))->unitNetMinor;
        $this->dispatch('analytics', payload: app(EcommerceEvents::class)->addToCart($product, $unitMinor, $configuration->quantity));
        // The mini cart opens and says the same: the page's toast list leaves this one out where that panel exists.
        $this->dispatch('toast', message: __('store.cart.added'), surface: 'cart');
    }
}
