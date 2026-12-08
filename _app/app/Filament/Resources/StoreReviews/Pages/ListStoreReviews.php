<?php

declare(strict_types=1);

namespace App\Filament\Resources\StoreReviews\Pages;

use App\Enums\ModerationStatus;
use App\Filament\Concerns\ShowsMenuTabs;
use App\Filament\Resources\StoreReviews\StoreReviewResource;
use App\Filament\Resources\StoreReviews\Widgets\StoreReviewSummaryWidget;
use App\Filament\Support\ModerationQueueTabs;
use App\Models\StoreReview;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;

final class ListStoreReviews extends ListRecords
{
    use ShowsMenuTabs;

    #[\Override]
    protected static string $resource = StoreReviewResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return ModerationQueueTabs::for(StoreReview::class, ModerationStatus::Pending);
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [StoreReviewSummaryWidget::class];
    }
}
