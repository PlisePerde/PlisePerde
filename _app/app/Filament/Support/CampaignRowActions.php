<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Enums\PromotionKind;
use App\Filament\Pages\CampaignReport;
use App\Filament\Resources\Campaigns\CampaignResource;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Widgets\Reports\CampaignTableWidget;
use App\Models\Promotion;
use App\Services\Audit\AuditLogger;
use App\Services\Reports\CampaignDetail;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Facades\Auth;
use stdClass;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * From a campaign figure to what stands behind it: codes and batches, the record itself and the table as a file (CE-02, CE-04).
 */
final class CampaignRowActions
{
    public static function codes(CampaignTableWidget $widget): Action
    {
        return Action::make('codes')->label(__('order_ops.reports.by_code'))->color('gray')->modalSubmitAction(false)
            ->visible(static fn (array $record): bool => $record['kind'] === PromotionKind::Code->value && CampaignReport::canAccess())
            ->schema(static function (array $record) use ($widget): array {
                $period = $widget->shownPeriod();
                $rows = $period === null ? [] : app(CampaignDetail::class)->byCode((int) $record['promotion_id'], (string) $record['currency'], ...$period);

                return [
                    TextEntry::make('rows')->hiddenLabel()->listWithLineBreaks()->placeholder(__('order_ops.material.none'))
                        ->state(array_map(static fn (stdClass $row): string => (string) __('order_ops.reports.code_line', ['code' => (string) ($row->code_key ?? '—'), 'batch' => (string) ($row->batch_key ?? '—'), 'uses' => (int) $row->uses, 'discount' => PanelMoney::format((int) $row->discount_minor, (string) $record['currency'])]), $rows)),
                ];
            });
    }

    public static function open(): Action
    {
        return Action::make('openCampaign')->label(__('order_ops.reports.open_record'))
            ->visible(static fn (array $record): bool => self::url($record) !== null)
            ->url(static fn (array $record): ?string => self::url($record));
    }

    public static function export(CampaignTableWidget $widget): Action
    {
        return Action::make('exportCampaigns')->label(__('order_ops.stock.export'))->color('gray')
            ->visible(static fn (): bool => CampaignReport::canAccess() && (bool) Auth::user()?->can('export_data'))
            ->action(static function () use ($widget): StreamedResponse {
                abort_unless(CampaignReport::canAccess() && Auth::user()?->can('export_data'), 403);
                $rows = array_values($widget->rows());
                app(AuditLogger::class)->record('export', 'campaign_report_exported', 'Campaign report exported', ['rows' => count($rows)], null, Auth::user());

                return response()->streamDownload(static function () use ($rows): void {
                    $out = fopen('php://output', 'wb');

                    if ($out === false) {
                        return;
                    }

                    CsvFile::begin($out);
                    fputcsv($out, ['campaign', 'kind', 'currency', 'uses', 'discount', 'revenue', 'refunded', 'net_revenue', 'new', 'returning', 'unknown'], ';', '"', '');

                    foreach ($rows as $row) {
                        fputcsv($out, SpreadsheetText::row([(string) $row['promotion'], (string) $row['kind'], (string) $row['currency'], (int) $row['uses'], (string) $row['discount'], (string) $row['revenue'], (string) $row['refunded'], (string) $row['net_revenue'], (int) $row['new'], (int) $row['returning'], (int) $row['unknown']]), ';', '"', '');
                    }

                    fclose($out);
                }, 'campaign-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private static function url(array $record): ?string
    {
        $promotion = Promotion::query()->find($record['promotion_id']);
        $resource = $record['kind'] === PromotionKind::Code->value ? CouponResource::class : CampaignResource::class;

        return $promotion instanceof Promotion && $promotion->offer_id === null && $resource::canEdit($promotion) ? $resource::getUrl('edit', ['record' => $promotion]) : null;
    }
}
