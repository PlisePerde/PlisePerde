<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Pages\Concerns\HasReportFilters;
use App\Filament\Support\ReportPeriodFilters;
use App\Filament\Support\SeoFindingRows;
use App\Filament\Widgets\Reports\IndexNowFailuresTableWidget;
use App\Filament\Widgets\Reports\SeoFindingsTableWidget;
use App\Filament\Widgets\Reports\SeoProblemsChartWidget;
use App\Filament\Widgets\Reports\SeoSummaryStatsWidget;
use App\Jobs\BuildSeoReport;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Localization\Locales;
use App\Services\Localization\ShopClock;
use App\Services\Reports\CsvFile;
use App\Services\Reports\SpreadsheetText;
use App\Services\Seo\IndexNow;
use App\Services\Seo\Llms\LlmsFullDocument;
use App\Services\Seo\SeoFindingAcknowledgements;
use App\Services\Seo\SeoReportSnapshot;
use App\Settings\SeoSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page as PanelPage;
use Filament\Schemas\Components\Component;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * SEO problems of the published content, the lists of the bulk report with a language filter and a CSV download
 * (docs/06-panels/admin-map.md §2.7 `seo-report`, docs/07-seo-geo/seo.md §3.3). The audit never changes content; the only
 * write is marking a finding as intended. The figures and the findings are widgets that read the page's language filter.
 */
final class SeoReport extends PanelPage
{
    use HasReportFilters;

    #[\Override]
    protected static ?string $slug = 'seo-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlassCircle;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:SeoReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.seo_report.title');
    }

    public function getTitle(): string
    {
        return __('admin.seo_report.title');
    }

    /**
     * When the figures below were calculated, and the site-wide warnings: what the last `llms-full.txt` build had to leave out to stay under its size limit (AI-16), and
     * IndexNow switched on without its key, so nothing can be announced (sitemap-robots.md edge cases).
     */
    public function getSubheading(): ?string
    {
        $dropped = LlmsFullDocument::truncation();
        $builtAt = app(SeoReportSnapshot::class)->builtAt();
        $warnings = array_filter([
            $builtAt === null ? (string) __('seo_panel.report.preparing') : (string) __('seo_panel.report.built_at', ['time' => app(ShopClock::class)->panelDateTime($builtAt->toImmutable())]),
            $dropped === null ? null : (string) __('admin.seo_report.llms_truncated', $dropped),
            app(SeoSettings::class)->indexnow_enabled && app(IndexNow::class)->key() === '' ? (string) __('admin.seo_report.indexnow_key_missing') : null,
        ]);

        return $warnings === [] ? null : implode(' ', $warnings);
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [SeoSummaryStatsWidget::class, SeoProblemsChartWidget::class];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [SeoFindingsTableWidget::class, IndexNowFailuresTableWidget::class];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultReportFilters(): array
    {
        return ['locale' => null];
    }

    /**
     * @return list<Component>
     */
    protected function reportFilterFields(): array
    {
        return ReportPeriodFilters::localeSchema();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalculate')->label(__('seo_panel.report.recalculate'))->icon(Heroicon::OutlinedArrowPath)->color('gray')->action(function (): void {
                abort_unless(self::canAccess(), 403);

                BuildSeoReport::dispatch();
                Notification::make()->success()->title(__('seo_panel.report.recalculate_queued'))->send();
            }),
            Action::make('export')->label(__('seo_panel.report.export'))->icon(Heroicon::OutlinedArrowDownTray)->visible(static fn (): bool => (bool) Auth::user()?->can('export_data'))->action(fn (): StreamedResponse => $this->download()),
        ];
    }

    private function download(): StreamedResponse
    {
        $actor = Auth::user();
        abort_unless($actor instanceof User && self::canAccess() && $actor->can('export_data'), 403);

        $locale = $this->filters['locale'] ?? null;
        $filtered = is_string($locale) && app(Locales::class)->isActive($locale) ? $locale : null;
        $rows = app(SeoFindingRows::class)->rows($filtered);
        $reasons = app(SeoFindingAcknowledgements::class)->reasons();
        // SEC-70: an export is written to the activity log.
        app(AuditLogger::class)->record('export', 'seo_report_exported', 'SEO report exported', ['locale' => $filtered], null, Auth::user());

        return response()->streamDownload(static function () use ($rows, $reasons): void {
            $out = fopen('php://output', 'wb');

            if ($out === false) {
                return;
            }

            CsvFile::begin($out);
            fputcsv($out, (array) __('seo_panel.report.csv_columns'), CsvFile::DELIMITER, '"', '');

            foreach ($rows as $row) {
                fputcsv($out, SpreadsheetText::row([$row['problem'], $row['locale'], $row['type'], $row['name'], $row['url'], $reasons[$row['key']] ?? '']), CsvFile::DELIMITER, '"', '');
            }

            fclose($out);
        }, 'seo-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
