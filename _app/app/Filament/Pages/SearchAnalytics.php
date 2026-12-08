<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Support\ReportPeriodFilters;
use App\Filament\Support\ResetSearchLogAction;
use App\Filament\Support\SearchExportAction;
use App\Filament\Widgets\Reports\EmptySearchesTableWidget;
use App\Filament\Widgets\Reports\PopularSearchesTableWidget;
use App\Filament\Widgets\Reports\SearchDailyChartWidget;
use App\Filament\Widgets\Reports\SearchEmptyShareChartWidget;
use App\Filament\Widgets\Reports\SearchEmptyTermsChartWidget;
use App\Filament\Widgets\Reports\SearchStatsWidget;
use App\Filament\Widgets\Reports\SearchTopTermsChartWidget;
use App\Models\User;
use App\Services\Localization\Locales;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Popular and empty-result searches (docs/06-panels/admin-map.md §2.7 `search-analytics`). Read only apart from the reset of the records; each visitor counts once
 * per query, and only folded query text is ever stored.
 */
final class SearchAnalytics extends Page
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'search-analytics';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:SearchAnalytics');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.search_analytics.title');
    }

    public function getTitle(): string
    {
        return __('admin.search_analytics.title');
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [SearchStatsWidget::class, SearchDailyChartWidget::class, SearchEmptyShareChartWidget::class, SearchTopTermsChartWidget::class, SearchEmptyTermsChartWidget::class];
    }

    protected function getHeaderActions(): array
    {
        return [SearchExportAction::make($this), ResetSearchLogAction::make()];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [PopularSearchesTableWidget::class, EmptySearchesTableWidget::class];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultReportFilters(): array
    {
        return ReportPeriodFilters::defaultPeriod() + ['locale' => app(Locales::class)->default()->code];
    }

    /**
     * @return list<Component>
     */
    protected function reportFilterFields(): array
    {
        return ReportPeriodFilters::schema(withLocale: true);
    }
}
