<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\CampaignReport;
use App\Filament\Widgets\Reports\Support\ReportStatsWidget;
use App\Services\Regions\BaseCurrency;
use App\Services\Reports\CampaignDetail;
use App\Services\Reports\CampaignReport as CampaignReportData;
use App\Services\Reports\MarginReport;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

/**
 * Uses and discount given in the range, added up per currency (currencies are never mixed) from the campaign rows.
 */
final class CampaignStatsWidget extends ReportStatsWidget
{
    protected static function reportPage(): string
    {
        return CampaignReport::class;
    }

    protected function getColumns(): int
    {
        return 2;
    }

    /**
     * Material margin, after discounts, of the measured lines of discounted orders; only for those who may see costs.
     */
    private function discountedMargin(): ?string
    {
        if (! Auth::user()?->can('view_costs')) {
            return null;
        }

        $share = $this->remember(CampaignDetail::class.':margin', static function (CarbonImmutable $from, CarbonImmutable $to): array {
            $numbers = array_flip(app(CampaignDetail::class)->discountedOrderNumbers($from, $to));
            $revenue = 0;
            $cost = 0;

            foreach ($numbers === [] ? [] : app(MarginReport::class)->between($from, $to)['lines'] as $line) {
                if (isset($numbers[$line['number']]) && $line['cost_minor'] !== null && ! $line['estimated']) {
                    $revenue += $line['revenue_minor'];
                    $cost += $line['cost_minor'];
                }
            }

            return ['margin' => $revenue - $cost, 'revenue' => $revenue];
        });

        return $share === null || $share['revenue'] === 0 ? '—' : $this->money($share['margin'], app(BaseCurrency::class)->code());
    }

    /**
     * @return list<Stat>
     */
    protected function getStats(): array
    {
        $rows = $this->report(CampaignReportData::class);
        $totals = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $total = $totals[$row['currency']] ?? ['uses' => 0, 'discount_minor' => 0];
            $totals[$row['currency']] = ['uses' => $total['uses'] + $row['uses'], 'discount_minor' => $total['discount_minor'] + $row['discount_minor']];
        }

        $stats = [];

        foreach ($totals as $currency => $total) {
            $stats[] = Stat::make($currency.' · '.__('admin_reports.campaign.uses'), $total['uses']);
            $stats[] = Stat::make($currency.' · '.__('admin_reports.campaign.discount'), $this->money($total['discount_minor'], (string) $currency));
        }

        $comparison = $this->remember(CampaignDetail::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(CampaignDetail::class)->comparison($from, $to));

        foreach ($comparison ?? [] as $currency => $sides) {
            foreach (['with', 'without'] as $side) {
                $stats[] = Stat::make($currency.' · '.__('order_ops.reports.comparison.'.$side), $sides[$side]['count'])
                    ->description(__('order_ops.reports.comparison.average', ['value' => $this->money(app(CampaignDetail::class)->average($sides[$side]), (string) $currency)]).' '.__('order_ops.reports.comparison.warning'));
            }
        }

        $margin = $this->discountedMargin();

        if ($margin !== null) {
            $stats[] = Stat::make(__('order_ops.reports.comparison.margin'), $margin)->description(__('order_ops.reports.comparison.margin_help'));
        }

        return $stats === [] ? [Stat::make(__('admin_reports.campaign.uses'), 0)->description(__('admin_reports.campaign.empty'))] : $stats;
    }
}
