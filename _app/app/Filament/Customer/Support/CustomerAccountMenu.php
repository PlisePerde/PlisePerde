<?php

declare(strict_types=1);

namespace App\Filament\Customer\Support;

use App\Models\User;
use App\Services\Routing\CustomerPanelPaths;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationManager;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Htmlable;

/**
 * The account menu of the shop header: the navigation of the customer panel itself, so a page added to the panel, hidden by
 * its access rule or renamed shows the same way in both places without a second list.
 */
final readonly class CustomerAccountMenu
{
    public function isOpenTo(User $user): bool
    {
        return $user->canAccessPanel($this->panel());
    }

    /**
     * Read for the signed-in member. Filament builds navigation for the current panel, so the customer panel is current for
     * exactly this read and the request's own panel (none on a shop page) is restored afterwards.
     *
     * @return list<array{label: string|null, items: list<array{label: string, url: string, icon: string|null, badge: string|null}>}>
     */
    public function groups(): array
    {
        $previous = Filament::getCurrentPanel();
        $this->switchTo($this->panel()->getId());

        try {
            return array_values(array_map($this->group(...), $this->panel()->getNavigation()));
        } finally {
            $this->switchTo($previous?->getId());
        }
    }

    private function panel(): Panel
    {
        // The panel of the language the shop page is read in, so the menu leads to that language (ADR-0754).
        return Filament::getPanels()[app(CustomerPanelPaths::class)->panelId()];
    }

    /** The navigation manager remembers the panel it was built for, so it is dropped with every switch. */
    private function switchTo(?string $panelId): void
    {
        Filament::setCurrentPanel($panelId);
        app()->forgetInstance(NavigationManager::class);
    }

    /**
     * @return array{label: string|null, items: list<array{label: string, url: string, icon: string|null, badge: string|null}>}
     */
    private function group(NavigationGroup $group): array
    {
        $items = [];

        foreach ($this->entries($group->getItems()) as $item) {
            foreach ([$item, ...$this->entries($item->getChildItems())] as $entry) {
                $items[] = $this->item($entry);
            }
        }

        $label = $group->getLabel();

        return ['label' => blank($label) ? null : $this->text($label), 'items' => $items];
    }

    /**
     * Filament hands a list of entries over as an array or as something that turns into one.
     *
     * @param  array<array-key, mixed>|Arrayable<array-key, mixed>  $items
     * @return list<NavigationItem>
     */
    private function entries(array|Arrayable $items): array
    {
        return array_values(array_filter($items instanceof Arrayable ? $items->toArray() : $items, static fn (mixed $item): bool => $item instanceof NavigationItem));
    }

    /**
     * @return array{label: string, url: string, icon: string|null, badge: string|null}
     */
    private function item(NavigationItem $item): array
    {
        $icon = $item->getIcon();
        $badge = $item->getBadge();

        return [
            'label' => $this->text($item->getLabel()),
            'url' => (string) $item->getUrl(),
            // The shop draws the outline set by its bare name ("o-home" is "home").
            'icon' => $icon instanceof Heroicon && str_starts_with($icon->value, 'o-') ? substr($icon->value, 2) : null,
            'badge' => blank($badge) ? null : $badge,
        ];
    }

    /** Filament allows a label as markup; the shop's menu prints its words. */
    private function text(string|Htmlable $label): string
    {
        return $label instanceof Htmlable ? trim(strip_tags($label->toHtml())) : $label;
    }
}
