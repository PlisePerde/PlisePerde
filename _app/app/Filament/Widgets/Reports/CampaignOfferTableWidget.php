<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\CampaignReport;
use App\Filament\Resources\Offers\OfferReportColumns;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Offers\OfferReport;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The upsell and cross-sell offers of the picked range: shows, additions to the cart, orders, conversion and the extra revenue
 * the lines of an offer brought, per currency (PNL-01-0533). Read from the daily offer stats, so it runs no order query.
 */
final class CampaignOfferTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return CampaignReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.campaign.offers_heading'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('title')->label(__('admin_reports.campaign.offer'))->description(fn (array $record): string => (string) __('admin.offers.kinds.'.$record['kind'])),
                TextColumn::make('impressions')->label(__('campaigns.offers.impressions'))->alignEnd(),
                TextColumn::make('add_to_carts')->label(__('campaigns.offers.add_to_carts'))->alignEnd(),
                TextColumn::make('orders')->label(__('campaigns.offers.orders'))->alignEnd(),
                TextColumn::make('conversion')->label(__('campaigns.offers.conversion'))->alignEnd(),
                TextColumn::make('revenue')->label(__('campaigns.offers.revenue'))->alignEnd(),
            ]);
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    public function rows(): array
    {
        $rows = $this->remember(OfferReport::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(OfferReport::class)->between($from, $to));

        return collect(is_array($rows) ? $rows : [])->mapWithKeys(static fn (array $row): array => [$row['offer_id'] => [
            'title' => $row['title'], 'kind' => $row['kind'], 'impressions' => $row['figures']->impressions, 'add_to_carts' => $row['figures']->addToCarts,
            'orders' => $row['figures']->orders, 'conversion' => OfferReportColumns::percent($row['figures']), 'revenue' => OfferReportColumns::revenue($row['figures']),
        ]])->all();
    }
}
