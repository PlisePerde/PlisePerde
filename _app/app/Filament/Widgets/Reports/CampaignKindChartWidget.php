<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\CampaignReport;
use App\Filament\Widgets\Reports\Support\ReportGroupedChartWidget;
use App\Services\Offers\OfferReport;
use App\Services\Reports\CampaignReport as CampaignReportData;
use Carbon\CarbonImmutable;

/**
 * Automatic campaigns, coupons and offers side by side: the orders each kind took part in, and the new customers among them.
 * An offer does not record whether its buyer is new, so that figure stays empty for offers instead of showing a made-up zero.
 */
final class CampaignKindChartWidget extends ReportGroupedChartWidget
{
    protected static function reportPage(): string
    {
        return CampaignReport::class;
    }

    public function getHeading(): string
    {
        return __('admin_reports.campaign.kind_heading');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function groups(): array
    {
        $campaigns = $this->report(CampaignReportData::class);
        $offers = $this->remember(OfferReport::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(OfferReport::class)->between($from, $to));
        $offerOrders = 0;

        foreach (is_array($offers) ? $offers : [] as $offer) {
            $offerOrders += $offer['figures']->orders;
        }

        $automatic = $this->sum($campaigns, 'automatic', 'uses');
        $code = $this->sum($campaigns, 'code', 'uses');

        if ($automatic + $code + $offerOrders === 0) {
            return [];
        }

        $names = [(string) __('admin_reports.campaign.kinds.automatic'), (string) __('admin_reports.campaign.kinds.code'), (string) __('admin_reports.campaign.offer')];

        return [
            (string) __('admin_reports.campaign.kind_orders') => [$names[0] => $automatic, $names[1] => $code, $names[2] => $offerOrders],
            (string) __('admin_reports.campaign.new') => [$names[0] => $this->sum($campaigns, 'automatic', 'new_customers'), $names[1] => $this->sum($campaigns, 'code', 'new_customers'), $names[2] => null],
        ];
    }

    /**
     * @param  'uses'|'new_customers'  $field
     */
    private function sum(mixed $rows, string $kind, string $field): int
    {
        $total = 0;

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && $row['kind'] === $kind) {
                $total += (int) $row[$field];
            }
        }

        return $total;
    }
}
