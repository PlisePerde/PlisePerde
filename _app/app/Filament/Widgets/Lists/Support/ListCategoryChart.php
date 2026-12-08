<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists\Support;

use App\Filament\Widgets\Concerns\BuildsCategoryChart;
use App\Filament\Widgets\Concerns\HandlesBlankChart;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\ChartWidget;

/**
 * A small chart of one series above a list screen (see {@see BuildsCategoryChart}): half the header wide, no polling, figures
 * cached for a short time, hidden and unread without the permissions of {@see ReadsListPeriod}.
 */
abstract class ListCategoryChart extends ChartWidget
{
    use BuildsCategoryChart;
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

    /**
     * What an empty chart says.
     */
    abstract protected function emptyText(): string;
}
