<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Regions\RegionChoices;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Every country of the "show all" window (spec 099, ADR-0825). The page is printed without them (it may come from the page cache,
 * and the list would weigh on every page for the few who open it); the list is asked for when the window first opens, then kept
 * for the rest of the visit.
 */
final class CountryList extends Component
{
    #[Locked]
    public bool $loaded = false;

    #[On('store-country-list')]
    public function load(): void
    {
        $this->loaded = true;
    }

    public function render(): View
    {
        return view('livewire.store.country-list', ['choices' => $this->loaded ? app(RegionChoices::class)->rows() : []]);
    }
}
