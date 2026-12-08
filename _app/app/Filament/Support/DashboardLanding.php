<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Navigation\AdminNavigation;
use App\Filament\Pages\Dashboard;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

/**
 * Where a person lands when the control panel has nothing for them: a role that sees no widget (the installer) would open an
 * empty page, so it is sent to the first screen of its own menu instead (S-AD-03).
 */
final readonly class DashboardLanding
{
    public function __construct(private AdminNavigation $navigation) {}

    /**
     * @param  array<class-string<Widget>|WidgetConfiguration>  $widgets
     */
    public function redirectUrl(array $widgets): ?string
    {
        $hasWidget = array_any($widgets, static function (string|WidgetConfiguration $widget): bool {
            $class = $widget instanceof WidgetConfiguration ? $widget->widget : $widget;

            return $class::canView();
        });

        return $hasWidget ? null : $this->firstOtherScreen();
    }

    private function firstOtherScreen(): ?string
    {
        $dashboard = Dashboard::getUrl();

        foreach ($this->navigation->mainGroups() as $group) {
            foreach ($this->urlsOf($group) as $url) {
                if ($url !== $dashboard) {
                    return $url;
                }
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function urlsOf(NavigationGroup $group): array
    {
        return array_values(collect($group->getItems())
            ->map(static fn (NavigationItem $item): ?string => $item->getUrl())
            ->filter()
            ->all());
    }
}
