<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Filament\Pages\WebVitalsReport;
use App\Services\Analytics\WebVitalsFormat;
use App\Services\Analytics\WebVitalsReport as WebVitalsFigures;
use Carbon\CarbonImmutable;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The Core Web Vitals of real visitors split by one dimension (page type or device), the busiest rows first.
 */
abstract class WebVitalsBreakdownTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    /**
     * @return 'by_page_type'|'by_device'
     */
    abstract protected function dimension(): string;

    abstract protected function heading(): string;

    /**
     * How the name of a row is written; the stored value by default.
     */
    protected function label(string $name): string
    {
        return $name;
    }

    protected static function reportPage(): string
    {
        return WebVitalsReport::class;
    }

    public function table(Table $table): Table
    {
        $columns = [
            TextColumn::make('name')->label($this->heading())->state(fn (array $record): string => $this->label($record['name'])),
            TextColumn::make('samples')->label(__('admin_reports.web_vitals.samples_column'))->alignEnd(),
        ];

        foreach (config()->array('analytics.rum.report_metrics') as $metric) {
            $columns[] = TextColumn::make('p75_'.$metric)->label(__('admin_reports.web_vitals.metrics.'.$metric))->alignEnd()
                ->state(static fn (array $record): string => WebVitalsFormat::value((string) $metric, $record['p75'][$metric] ?? null));
        }

        return $this->base($table, $this->heading())->records(fn (): array => $this->rows())->columns($columns);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function rows(): array
    {
        $figures = $this->remember(WebVitalsFigures::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(WebVitalsFigures::class)->between($from, $to));

        return collect($figures[$this->dimension()] ?? [])->mapWithKeys(static fn (array $row): array => [$row['name'] => $row])->all();
    }
}
