<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Store\Comparison\ProductQuickView;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The one quick view dialog of a page (spec 063): a product card sends a public id, the server fills the dialog. One dialog per
 * page keeps a long list inside its HTML budget.
 */
final class QuickViewPanel extends Component
{
    #[Locked]
    public string $locale = '';

    #[Locked]
    public string $product = '';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
    }

    public function hydrate(): void
    {
        if ($this->locale !== '') {
            app()->setLocale($this->locale);
        }
    }

    public function show(string $product): void
    {
        $this->product = $product;
    }

    public function render(): View
    {
        return view('livewire.store.quick-view-panel', ['view' => $this->product === '' ? null : app(ProductQuickView::class)->for($this->product)]);
    }
}
