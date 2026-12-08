<?php

declare(strict_types=1);

namespace App\Livewire\Store;

use App\Services\Menu\MenuProductPanels;
use App\Settings\AppearanceSettings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The products under a category item of the main menu (ADR-0769). The header is printed without any of them (it may come from the
 * page cache); the list of a category is asked for when its item is first pointed at, then kept for the rest of the visit. The
 * products come from the cached listing of the category, in the order of its page, as the same card rows.
 */
final class MenuProducts extends Component
{
    /** @var list<string> public ids of the categories asked for so far */
    #[Locked]
    public array $loaded = [];

    #[On('main-menu-products')]
    public function show(string $category): void
    {
        if (! app(AppearanceSettings::class)->menu_products_enabled || in_array($category, $this->loaded, true)) {
            return;
        }

        if (array_key_exists($category, app(MenuProductPanels::class)->entries())) {
            $this->loaded[] = $category;
        }
    }

    public function render(): View
    {
        $limit = max(1, app(AppearanceSettings::class)->menu_products_limit);
        $panels = [];

        foreach ($this->loaded as $publicId) {
            $panel = app(MenuProductPanels::class)->panel($publicId, $limit, app()->getLocale());

            if ($panel !== null) {
                $panels[] = $panel;
            }
        }

        return view('livewire.store.menu-products', ['panels' => $panels]);
    }
}
