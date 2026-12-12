<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Favorites\FavoriteService;
use App\Services\Store\NewArrivals;
use App\Settings\AppearanceSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The product lists of the favourites page: favourites and recently viewed. The browser only sends the public ids it remembers;
 * the server checks them against the catalogue and prints the cards, so no script builds markup (design-system DS-17).
 */
final class SavedProducts extends Component
{
    private const string PUBLIC_ID = '/^[0-9A-Za-z]{26}$/';

    #[Locked]
    public string $kind = 'favorites';

    #[Locked]
    public string $locale = '';

    /** @var list<string> */
    #[Locked]
    public array $ids = [];

    #[Locked]
    public bool $loaded = false;

    public function mount(string $kind): void
    {
        $this->kind = $kind === 'recent' ? 'recent' : 'favorites';
        $this->locale = app()->getLocale();
    }

    public function hydrate(): void
    {
        if ($this->locale !== '') {
            app()->setLocale($this->locale);
        }
    }

    /**
     * @param  array<array-key, mixed>  $ids
     */
    public function show(array $ids): void
    {
        $this->ids = array_slice(array_values(array_unique(array_filter($ids, static fn (mixed $id): bool => is_string($id) && preg_match(self::PUBLIC_ID, $id) === 1))), 0, $this->limit());
        $this->loaded = true;
    }

    private function limit(): int
    {
        return $this->kind === 'recent' ? max(1, app(AppearanceSettings::class)->recently_viewed_count) : FavoriteService::LIMIT;
    }

    public function render(): View
    {
        return view('livewire.store.saved-products', ['cards' => $this->cards()]);
    }

    /**
     * Published products in the browser's order; unknown ids and products without an address in this language are left out.
     *
     * @return list<array<string, mixed>>
     */
    private function cards(): array
    {
        return app(NewArrivals::class)->forPublicIds($this->ids, $this->locale, FavoriteService::LIMIT);
    }
}
