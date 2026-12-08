<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Widgets\Reports\AbandonedChannelChartWidget;
use App\Filament\Widgets\Reports\AbandonedChannelTableWidget;
use App\Filament\Widgets\Reports\AbandonedRecoveredTableWidget;
use App\Filament\Widgets\Reports\AbandonedRecoveryTrendChartWidget;
use App\Filament\Widgets\Reports\AbandonedSkipReasonChartWidget;
use App\Filament\Widgets\Reports\AbandonedSkipReasonTableWidget;
use App\Filament\Widgets\Reports\AbandonedStatsWidget;
use App\Filament\Widgets\Reports\AbandonedStepChartWidget;
use App\Filament\Widgets\Reports\AbandonedStepRateTableWidget;
use App\Models\User;
use App\Settings\AutomationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Abandoned-checkout results for a date range (docs/06-panels/blueprints/admin-abandoned-cart-report.md, OTM-40). Read only;
 * the widgets check the permission again: hiding a page is not authorization. The recovered revenue is money, so
 * `view_prices` is needed on top of the report permission.
 */
final class AbandonedCartReport extends Page
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'abandoned-cart-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:AbandonedCartReport') && $user->can('view_prices');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.abandoned_report.title');
    }

    public function getTitle(): string
    {
        return __('admin.abandoned_report.title');
    }

    public function getSubheading(): ?string
    {
        return app(AutomationSettings::class)->abandoned_cart_attribution_days === null ? (string) __('admin_reports.abandoned.attribution_missing') : null;
    }

    /**
     * The settings that send the reminders and the record of what was sent (CF-04).
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('automations')->label(__('order_ops.reports.open_automations'))->color('gray')->visible(static fn (): bool => Automations::canAccess())->url(static fn (): string => Automations::getUrl()),
            Action::make('log')->label(__('order_ops.preview.log'))->color('gray')->visible(static fn (): bool => MessageLogResource::canViewAny())
                ->url(static fn (): string => MessageLogResource::getUrl('index', ['filters' => ['template_key' => ['value' => 'abandoned_checkout']]])),
        ];
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [AbandonedStatsWidget::class, AbandonedStepChartWidget::class, AbandonedChannelChartWidget::class, AbandonedRecoveryTrendChartWidget::class, AbandonedSkipReasonChartWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [AbandonedSkipReasonTableWidget::class, AbandonedRecoveredTableWidget::class, AbandonedStepRateTableWidget::class, AbandonedChannelTableWidget::class];
    }
}
