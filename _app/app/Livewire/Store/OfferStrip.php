<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Cart\CurrentCart;
use App\Services\Offers\OfferService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The offers of a product page (KMP-40). The page itself is served from the guest page cache, so the visitor-specific list loads
 * after it as a lazy island and each impression is counted once per session and day (KMP-45).
 */
#[Lazy]
final class OfferStrip extends Component
{
    #[Locked]
    public int $productId = 0;

    public function placeholder(): View
    {
        return view('livewire.store.offer-strip-placeholder');
    }

    public function render(): View
    {
        $service = app(OfferService::class);
        $offers = $service->forProduct($this->productId, app(CurrentCart::class)->find(), app()->getLocale());
        $service->recordImpressions(array_column($offers, 'id'), session()->driver());

        return view('livewire.store.offer-strip', ['offers' => $offers]);
    }
}
