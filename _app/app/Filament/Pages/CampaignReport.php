<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Widgets\Reports\CampaignDiscountChartWidget;
use App\Filament\Widgets\Reports\CampaignKindChartWidget;
use App\Filament\Widgets\Reports\CampaignOfferTableWidget;
use App\Filament\Widgets\Reports\CampaignStatsWidget;
use App\Filament\Widgets\Reports\CampaignTableWidget;
use App\Filament\Widgets\Reports\CampaignUsesChartWidget;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Campaign and coupon results for a date range (docs/06-panels/admin-map.md `campaign-report`, campaigns.md §4). Read only;
 * amounts stay per currency (KMP-56). The widgets check the permission again: hiding a page is not authorization.
 */
final class CampaignReport extends Page
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'campaign-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:CampaignReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.campaign_report.title');
    }

    public function getTitle(): string
    {
        return __('admin.campaign_report.title');
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [CampaignStatsWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [CampaignTableWidget::class, CampaignOfferTableWidget::class, CampaignUsesChartWidget::class, CampaignDiscountChartWidget::class, CampaignKindChartWidget::class];
    }
}
