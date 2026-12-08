<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Enums\MessageLogStatus;
use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Widgets\Reports\Support\ReportStatsWidget;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;
use App\Settings\AutomationSettings;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Checkouts started, reminders sent, opt-outs and orders that finished without the recovery link; the recovered baskets and
 * their revenue per currency sit in the description. Without an attribution window nothing can be called recovered, so the
 * widget says so instead of showing zero.
 */
final class AbandonedStatsWidget extends ReportStatsWidget
{
    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    protected function getDescription(): string
    {
        return (string) __('admin_reports.abandoned.without_link_help');
    }

    protected function getColumns(): int
    {
        return 4;
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $report = $this->report(AbandonedCartReportData::class);

        if (! is_array($report)) {
            return [];
        }

        /** @var list<array{currency: string, count: int, revenue_minor: int}> $rows */
        $rows = $report['recovered'];
        $recovered = app(AutomationSettings::class)->abandoned_cart_attribution_days === null
            ? __('admin_reports.abandoned.attribution_missing')
            : collect($rows)->map(fn (array $row): string => $row['currency'].' · '.__('admin_reports.abandoned.recovered_description', ['count' => $row['count']]).' · '.$this->money($row['revenue_minor'], $row['currency']))->implode(' | ');

        $recoveredCount = array_sum(array_column($rows, 'count'));
        $failed = Stat::make(__('order_ops.reports.failed_sends'), $report['failed'])->color($report['failed'] > 0 ? 'danger' : 'gray');

        return [
            Stat::make(__('admin_reports.abandoned.started'), $report['started']),
            Stat::make(__('admin_reports.abandoned.sent'), $report['sent']),
            MessageLogResource::canViewAny() ? $failed->url(MessageLogResource::getUrl('index', ['filters' => ['status' => ['value' => MessageLogStatus::Failed->value]]])) : $failed,
            Stat::make(__('admin_reports.abandoned.opted_out'), $report['opted_out']),
            Stat::make(__('order_ops.reports.recovered'), $recoveredCount)->description($recovered === '' ? __('admin_reports.common.none') : $recovered),
            Stat::make(__('order_ops.reports.recovery_rate'), $report['started'] === 0 ? '—' : app(MoneyFormatter::class)->percent(intdiv($recoveredCount * 20000 + $report['started'], 2 * $report['started']), app()->getLocale()))
                ->description(__('order_ops.reports.recovery_definition')),
            Stat::make(__('order_ops.reports.abandoned_value'), $report['abandoned_value'] === [] ? '—' : implode(' | ', array_map(fn (array $row): string => $this->money($row['value_minor'], $row['currency']), $report['abandoned_value'])))
                ->description(__('order_ops.reports.abandoned_value_definition')),
            Stat::make(__('admin_reports.abandoned.without_link'), $report['completed_without_link']),
        ];
    }
}
