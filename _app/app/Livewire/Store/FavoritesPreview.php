<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Favorites\FavoriteService;
use App\Services\Store\NewArrivals;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The preview under the header's heart. The page is printed without any favourite (it may come from the page cache); the list
 * is asked for when the preview opens, with the ids the browser remembers.
 */
final class FavoritesPreview extends Component
{
    #[Locked]
    public bool $loaded = false;

    /** @var list<string> */
    #[Locked]
    public array $ids = [];

    /**
     * @param  array<array-key, mixed>  $browserIds
     */
    public function load(array $browserIds = []): void
    {
        $userId = Auth::id();
        $this->ids = app(FavoriteService::class)->visitorList($userId === null ? null : (int) $userId, $browserIds);
        $this->loaded = true;
    }

    public function render(): View
    {
        $limit = config()->integer('store.header_preview.limit');

        return view('livewire.store.favorites-preview', ['cards' => app(NewArrivals::class)->forPublicIds($this->ids, app()->getLocale(), $limit)]);
    }
}
