<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Livewire\Concerns\ManagesCartLines;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Cart counter and side panel. It lists what the cart service holds and changes quantities through it; nothing is
 * priced here (SHB-02). The counter updates on the cart-updated event without a page reload (PWA-04).
 */
final class MiniCart extends Component
{
    use ManagesCartLines;

    public bool $open = false;

    /** The phone instance (app shell) is a bottom sheet without a trigger of its own (T-2.6.08); the header one is the desktop drawer. */
    #[Locked]
    public bool $phone = false;

    public bool $justAdded = false;

    /** The preview under the header's cart icon was asked for; until then the page holds no line of the cart (spec 065 B). */
    #[Locked]
    public bool $previewing = false;

    /** The line the last "add to cart" stored and how many it added; the confirmation on top of the panel names them. */
    #[Locked]
    public ?int $addedLineId = null;

    #[Locked]
    public int $addedQuantity = 1;

    /**
     * After "add to cart" the instance of the visible screen size opens (the view asks, because only the browser knows which one
     * is on screen: opening the hidden one would make the whole page inert).
     */
    public function showAdded(?int $lineId = null, int $quantity = 1): void
    {
        $this->addedLineId = $lineId;
        $this->addedQuantity = max(1, $quantity);
        $this->justAdded = true;
        $this->open = true;
    }

    /**
     * Named differently from the `$open` property on purpose: Livewire resolves `wire:click="open"` to the property first, so a
     * method of the same name would never be called from the cart button.
     */
    public function show(): void
    {
        $this->open = true;
    }

    public function preview(): void
    {
        $this->previewing = ! $this->phone;
    }

    public function close(): void
    {
        $this->open = false;
        $this->justAdded = false;
        $this->addedLineId = null;
    }

    public function render(): View
    {
        return view('livewire.store.mini-cart');
    }
}
