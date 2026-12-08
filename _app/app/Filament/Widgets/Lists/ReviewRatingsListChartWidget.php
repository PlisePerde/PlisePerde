<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Resources\Reviews\ReviewResource;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use Illuminate\Support\Facades\DB;

/**
 * Product reviews of every status by star rating (1 to 5, every rating listed), above the review list. Counts only: no text, no author.
 */
final class ReviewRatingsListChartWidget extends ListCategoryChart
{
    private const int LOWEST = 1;

    private const int HIGHEST = 5;

    protected static function listAllowed(): bool
    {
        return ReviewResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.reviews.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.reviews.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.review_rating.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function cacheVariant(): string
    {
        return 'all';
    }

    protected function categories(): array
    {
        $counts = DB::table('reviews')->whereBetween('rating', [self::LOWEST, self::HIGHEST])->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $stars = [];

        for ($rating = self::HIGHEST; $rating >= self::LOWEST; $rating--) {
            $stars[(string) __('admin_dashboard.charts.review_rating.stars', ['count' => $rating])] = (int) ($counts[$rating] ?? 0);
        }

        return $stars;
    }
}
