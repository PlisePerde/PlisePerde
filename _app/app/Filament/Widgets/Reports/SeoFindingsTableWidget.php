<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SeoReport;
use App\Filament\Support\SeoFindingRows;
use App\Filament\Widgets\Reports\Support\ReadsSeoFindings;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Filament\Widgets\Reports\Support\SeoFindingActions;
use App\Services\Seo\FoldedText;
use App\Services\Seo\SeoAudit;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Every finding of the audit with the screen that fixes it; paged (a shop can have hundreds) and filterable by problem. The key
 * of a row is `{problem}|{language}|{type}|{id}`.
 */
final class SeoFindingsTableWidget extends ReportTableWidget
{
    use ReadsSeoFindings;

    private const string OPEN = 'open';

    private const string ACKNOWLEDGED = 'acknowledged';

    protected static function reportPage(): string
    {
        return SeoReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, __('admin_reports.seo.findings_heading'), paginated: true)
            ->records(fn (int $page, int $recordsPerPage, array $filters, ?string $search): LengthAwarePaginator => $this->paginate($this->matching($this->inState($this->rows($filters['problem']['value'] ?? null, $filters['severity']['value'] ?? null), $filters['state']['value'] ?? null), $filters['type']['value'] ?? null, $search), $page, $recordsPerPage))
            ->searchable()
            ->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('severity')->label(__('order_ops.seo_severity.column'))->badge()
                    ->formatStateUsing(static fn (string $state): string => (string) __('order_ops.seo_severity.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        'error' => 'danger', 'warning' => 'warning', default => 'gray'
                    }),
                TextColumn::make('problemLabel')->label(__('admin_reports.seo.problem'))->wrap()->description(static fn (array $record): string => (string) __('order_ops.seo_advice.'.$record['problem'])),
                TextColumn::make('locale')->label(__('admin_reports.seo.language')),
                TextColumn::make('typeLabel')->label(__('admin_reports.seo.type')),
                TextColumn::make('name')->label(__('admin_reports.seo.name'))->url(static fn (array $record): ?string => $record['url'] === SeoFindingRows::NO_URL ? null : $record['url']),
                TextColumn::make('reason')->label(__('content_followups.seo.reason'))->placeholder('—')->wrap(),
            ])
            ->recordActions(SeoFindingActions::make(fn () => $this->dispatch('seo-findings-changed')))
            ->filters([
                SelectFilter::make('state')->label(__('content_followups.seo.state'))->default(self::OPEN)->options([self::OPEN => __('content_followups.seo.open'), self::ACKNOWLEDGED => __('content_followups.seo.acknowledged')]),
                SelectFilter::make('severity')->label(__('order_ops.seo_severity.column'))->options(static fn (): array => ['error' => __('order_ops.seo_severity.error'), 'warning' => __('order_ops.seo_severity.warning'), 'info' => __('order_ops.seo_severity.info')]),
                SelectFilter::make('type')->label(__('admin_reports.seo.type'))->options(static fn (): array => array_filter((array) __('seo_panel.report.types'), is_string(...))),
                SelectFilter::make('problem')->label(__('admin_reports.seo.problem'))->options(array_combine(SeoAudit::PROBLEMS, array_map(static fn (string $problem): string => (string) __('seo_panel.report.problems.'.$problem), SeoAudit::PROBLEMS))),
            ]);
    }

    /**
     * Open findings by default; "intended" ones on request. An empty choice shows both.
     *
     * @param  array<array-key, array<string, mixed>>  $rows
     * @return array<array-key, array<string, mixed>>
     */
    private function inState(array $rows, mixed $state): array
    {
        return match ($state) {
            self::OPEN => array_filter($rows, static fn (array $row): bool => $row['reason'] === null),
            self::ACKNOWLEDGED => array_filter($rows, static fn (array $row): bool => $row['reason'] !== null),
            default => $rows,
        };
    }

    /**
     * One kind of content, and names holding the typed words; letters are compared the way the language folds them.
     *
     * @param  array<array-key, array<string, mixed>>  $rows
     * @return array<array-key, array<string, mixed>>
     */
    private function matching(array $rows, mixed $type, ?string $search): array
    {
        $needle = $search === null ? '' : FoldedText::of(trim($search), 'tr');

        return array_filter($rows, static fn (array $row): bool => (! is_string($type) || $type === '' || $row['type'] === $type)
            && ($needle === '' || str_contains(FoldedText::of((string) $row['name'], 'tr'), $needle)));
    }

    /**
     * @return array<array-key, array<string, mixed>>
     */
    private function rows(mixed $problem, mixed $severity): array
    {
        return collect($this->markedFindings())
            ->when(is_string($severity) && $severity !== '', static fn (Collection $rows): Collection => $rows->filter(static fn (array $row): bool => SeoAudit::severityOf($row['problem']) === $severity))
            ->when(is_string($problem) && in_array($problem, SeoAudit::PROBLEMS, true), static fn (Collection $rows): Collection => $rows->where('problem', $problem))
            ->mapWithKeys(static fn (array $row): array => [$row['key'] => $row + ['severity' => SeoAudit::severityOf($row['problem']), 'problemLabel' => (string) __('seo_panel.report.problems.'.$row['problem']), 'typeLabel' => (string) __('seo_panel.report.types.'.$row['type'])]])->all();
    }
}
