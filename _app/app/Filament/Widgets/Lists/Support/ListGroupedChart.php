<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists\Support;

use App\Filament\Widgets\Concerns\BuildsGroupedChart;
use App\Filament\Widgets\Concerns\HandlesBlankChart;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;

/**
 * A small chart of several series above a list screen (see {@see BuildsGroupedChart}); the same rules as {@see ListCategoryChart}.
 */
abstract class ListGroupedChart extends ChartWidget
{
    use BuildsGroupedChart;
    use HandlesBlankChart;
    use ReadsListPeriod;

    #[\Override]
    protected ?string $pollingInterval = null;

    #[\Override]
    protected ?string $maxHeight = '220px';

    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected function cacheVariant(): string
    {
        return $this->periodVariant();
    }

    #[Unexposed]
    public function getEmptyStateHeading(): string
    {
        return $this->failed() ? (string) __('admin_dashboard.failure.heading') : $this->emptyText();
    }

    abstract protected function emptyText(): string;
}
