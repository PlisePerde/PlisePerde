<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Widgets\Dashboard\Support\DashboardCategoryChart;
use App\Filament\Widgets\DashboardWidgetAccess;
use Illuminate\Support\Facades\DB;

/**
 * Approved product reviews by star rating (1 to 5, every rating listed). Counts only; no review text or author is read.
 */
final class ReviewRatingChartWidget extends DashboardCategoryChart
{
    private const int LOWEST = 1;

    private const int HIGHEST = 5;

    #[\Override]
    protected static ?int $sort = 25;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:ReviewRatingChartWidget');
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.charts.review_rating.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.charts.review_rating.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.review_rating.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function categories(): array
    {
        $counts = DB::table('reviews')->where('status', 'approved')->whereBetween('rating', [self::LOWEST, self::HIGHEST])
            ->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $stars = [];

        for ($rating = self::HIGHEST; $rating >= self::LOWEST; $rating--) {
            $stars[(string) __('admin_dashboard.charts.review_rating.stars', ['count' => $rating])] = (int) ($counts[$rating] ?? 0);
        }

        return $stars;
    }
}
