<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\AbandonedCartReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Reports\AbandonedCartReport as AbandonedCartReportData;
use App\Services\Reports\ShareOfTotal;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Reminders sent and carts recovered per channel (OTM-40); a recovery belongs to the last channel that reached the cart.
 */
final class AbandonedChannelTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    protected static function reportPage(): string
    {
        return AbandonedCartReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.abandoned.channels'))
            ->description(__('order_ops.conversion.channels'))
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('channel')->label(__('admin.notifications.channel')),
                TextColumn::make('carts')->label(__('order_ops.conversion.carts'))->alignEnd(),
                TextColumn::make('sent')->label(__('admin_reports.abandoned.sent'))->alignEnd(),
                TextColumn::make('recovered')->label(__('admin_reports.abandoned.recovered_count'))->alignEnd(),
                TextColumn::make('rate')->label(__('admin_reports.abandoned.conversion'))->alignEnd(),
            ]);
    }

    /**
     * @return array<string, array{channel: string, carts: int, sent: int, recovered: int, rate: string}>
     */
    private function rows(): array
    {
        $report = $this->report(AbandonedCartReportData::class);
        /** @var array<string, array{sent: int, carts: int, recovered: int}> $channels */
        $channels = is_array($report) ? $report['by_channel'] : [];

        return collect($channels)->map(static fn (array $row, string $channel): array => ['channel' => (string) __('admin.notifications.channels.'.$channel), 'carts' => $row['carts'], 'sent' => $row['sent'], 'recovered' => $row['recovered'], 'rate' => ShareOfTotal::percent($row['recovered'], $row['carts'])])->all();
    }
}
