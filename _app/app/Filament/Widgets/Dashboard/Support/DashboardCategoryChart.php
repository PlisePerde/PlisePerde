<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard\Support;

use App\Filament\Widgets\Concerns\BuildsCategoryChart;
use App\Filament\Widgets\Concerns\HandlesBlankChart;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;

/**
 * A small chart of the control panel: one series of named whole numbers (see {@see BuildsCategoryChart}), half the grid wide, refreshed
 * once a minute while the tab is visible. Every subclass decides in `canView()` who may see it (Filament's default is "everybody").
 */
abstract class DashboardCategoryChart extends ChartWidget
{
    use BuildsCategoryChart;
    use HandlesBlankChart;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    #[\Override]
    protected ?string $pollingInterval = '60s.visible';

    #[\Override]
    protected ?string $maxHeight = '240px';

    /**
     * A widget is a component with an endpoint of its own: hiding it on the page protects nothing, so every request checks the
     * permission again and no figure is read for a user without it.
     */
    public function boot(): void
    {
        abort_unless(static::canView(), 403);
    }

    #[Unexposed]
    public function getEmptyStateHeading(): string
    {
        return $this->failed() ? (string) __('admin_dashboard.failure.heading') : $this->emptyText();
    }

    /**
     * What an empty chart says.
     */
    abstract protected function emptyText(): string;
}
