<?php

declare(strict_types=1);

namespace App\Filament\Support;

use App\Filament\Pages\SearchAnalytics;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use App\Services\Reports\ReportPeriod;
use App\Services\Search\SearchExport;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The two search lists of the chosen period and language as a file (BZ-03).
 */
final class SearchExportAction
{
    public static function make(SearchAnalytics $page): Action
    {
        return Action::make('export')->label(__('order_ops.stock.export'))->color('gray')
            ->visible(static fn (): bool => SearchAnalytics::canAccess() && (bool) Auth::user()?->can('export_data'))
            ->action(static function () use ($page): ?StreamedResponse {
                abort_unless(SearchAnalytics::canAccess() && Auth::user()?->can('export_data'), 403);
                $locales = app(Locales::class);
                $locale = $page->filters['locale'] ?? $locales->default()->code;
                $period = ReportPeriod::of($page->filters ?? []);

                if ($period === null || ! is_string($locale) || ! $locales->isActive($locale)) {
                    return null;
                }

                app(AuditLogger::class)->record('export', 'search_report_exported', 'Search report exported', ['locale' => $locale, 'from' => $period[0]->toDateString(), 'to' => $period[1]->toDateString()], null, Auth::user());
                $csv = app(SearchExport::class)->csv($period[0], $period[1], $locale);

                return response()->streamDownload(static function () use ($csv): void {
                    echo $csv;
                }, 'search-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            });
    }
}
