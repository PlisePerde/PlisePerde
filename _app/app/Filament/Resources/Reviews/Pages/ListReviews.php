<?php

declare(strict_types=1);

namespace App\Filament\Resources\Reviews\Pages;

use App\Enums\ModerationStatus;
use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Support\ModerationQueueTabs;
use App\Filament\Widgets\Lists\ReviewRatingsListChartWidget;
use App\Models\Review;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

final class ListReviews extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = ReviewResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return ModerationQueueTabs::for(Review::class, ModerationStatus::Pending);
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [ReviewRatingsListChartWidget::class];
    }
}
