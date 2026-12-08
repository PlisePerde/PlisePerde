<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\CampaignReport;
use App\Filament\Support\CampaignRowActions;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\CampaignReport as CampaignReportData;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * One row per campaign and currency; a campaign title is not unique, so the key of a row is `{promotion_id}|{currency}`.
 * The most used campaign comes first.
 */
final class CampaignTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return CampaignReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.campaign.table_heading'))
            ->description(__('order_ops.report_refunds.campaign_note'))
            ->records(fn (): array => $this->rows())
            ->recordActions([CampaignRowActions::codes($this), CampaignRowActions::open()])
            ->headerActions([CampaignRowActions::export($this)])
            ->columns([
                TextColumn::make('promotion')->label(__('admin_reports.campaign.campaign'))->description(fn (array $record): string => (string) __('admin_reports.campaign.kinds.'.$record['kind'])),
                TextColumn::make('currency')->label(__('admin_reports.common.currency')),
                TextColumn::make('uses')->label(__('admin_reports.campaign.uses'))->alignEnd(),
                TextColumn::make('discount')->label(__('admin_reports.campaign.discount'))->alignEnd(),
                TextColumn::make('revenue')->label(__('admin_reports.campaign.revenue'))->alignEnd(),
                TextColumn::make('refunded')->label(__('order_ops.report_refunds.refunded'))->alignEnd(),
                TextColumn::make('net_revenue')->label(__('order_ops.report_refunds.campaign_net'))->alignEnd(),
                TextColumn::make('average')->label(__('admin_reports.campaign.average'))->alignEnd(),
                TextColumn::make('new')->label(__('admin_reports.campaign.new'))->alignEnd(),
                TextColumn::make('returning')->label(__('admin_reports.campaign.returning'))->alignEnd(),
                TextColumn::make('unknown')->label(__('admin_reports.campaign.unknown'))->alignEnd(),
            ]);
    }

    /**
     * The days the page shows, for the actions of a row.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public function shownPeriod(): ?array
    {
        return $this->period();
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    public function rows(): array
    {
        $report = $this->report(CampaignReportData::class);
        $rows = collect(is_array($report) ? $report : [])->sortByDesc('uses');

        return $rows->mapWithKeys(fn (array $row): array => [$row['promotion_id'].'|'.$row['currency'] => [
            'promotion_id' => $row['promotion_id'], 'promotion' => $row['promotion'], 'kind' => $row['kind'], 'currency' => $row['currency'], 'uses' => $row['uses'],
            'discount' => $this->tableMoney($row['discount_minor'], $row['currency']), 'revenue' => $this->tableMoney($row['revenue_minor'], $row['currency']), 'average' => $this->tableMoney($row['average_minor'], $row['currency']),
            'refunded' => $this->tableMoney($row['refunded_minor'], $row['currency']), 'net_revenue' => $this->tableMoney($row['net_revenue_minor'], $row['currency']),
            'new' => $row['new_customers'], 'returning' => $row['returning_customers'], 'unknown' => $row['unknown_customers'],
        ]])->all();
    }
}
