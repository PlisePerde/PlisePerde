<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Filament\Pages\SearchAnalytics;
use App\Filament\Resources\SearchSynonyms\SearchSynonymResource;
use App\Services\Localization\Locales;
use App\Services\Routing\StorePages;
use App\Services\Search\ProductSearch;
use App\Services\Search\SearchLog;
use App\Services\Search\SynonymTrial;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * A list of searched queries of one language for the picked range. The language comes from the page state, which can be
 * tampered with, so only an active language is ever queried; the key of a row is the folded query (unique per language).
 */
abstract class SearchQueryTableWidget extends ReportTableWidget
{
    #[\Override]
    protected int|string|array $columnSpan = 1;

    /**
     * @return 'popular'|'empty' the list of the search report this widget shows
     */
    abstract protected function list(): string;

    abstract protected function heading(): string;

    protected static function reportPage(): string
    {
        return SearchAnalytics::class;
    }

    public function table(Table $table): Table
    {
        // Asked once for the whole table: the answer is the same for every row.
        $canCreate = $this->list() === 'empty' && SearchSynonymResource::canCreate();

        return $this->base($table, $this->heading())
            ->records(fn (): array => $this->rows())
            ->columns([
                TextColumn::make('query')->label(__('admin_reports.search.query')),
                TextColumn::make('searches')->label(__('admin_reports.search.searches'))->alignEnd(),
                // For the unanswered list: whether the word finds anything today and whether a group already covers it.
                ...($this->list() === 'empty' ? [
                    TextColumn::make('now')->label(__('order_ops.search_stats.now'))->alignEnd()
                        ->state(fn (array $record): int => count(app(ProductSearch::class)->find($record['query'], (string) $this->locale()))),
                    TextColumn::make('has_group')->label(__('order_ops.search_stats.has_group'))->badge()->placeholder('—')
                        ->state(static fn (array $record): ?string => app(SynonymTrial::class)->taken([$record['query']], null) === [] ? null : (string) __('order_ops.search_stats.grouped')),
                ] : []),
            ])
            ->recordActions($this->list() === 'empty' ? [
                Action::make('addSynonym')->label(__('admin_reports.search.add_synonym'))->link()
                    ->visible($canCreate)
                    ->url(fn (array $record): string => SearchSynonymResource::getUrl('create', ['term' => $record['query'], 'locale' => (string) $this->locale()])),
                Action::make('tryOnSite')->label(__('order_ops.search_stats.try'))->link()
                    ->url(fn (array $record): string => app(StorePages::class)->path('search', (string) $this->locale()).'?q='.rawurlencode($record['query']), shouldOpenInNewTab: true),
            ] : []);
    }

    /**
     * The language of the report: the default one when the page names none, nothing when it names one that is not active.
     */
    private function locale(): ?string
    {
        $locales = app(Locales::class);
        $locale = $this->pageFilters['locale'] ?? $locales->default()->code;

        return is_string($locale) && $locales->isActive($locale) ? $locale : null;
    }

    /**
     * @return array<string, array{query: string, searches: int}>
     */
    private function rows(): array
    {
        $locale = $this->locale();

        if ($locale === null) {
            return [];
        }

        $report = $this->remember(SearchLog::class, static fn ($from, $to): array => app(SearchLog::class)->report($from, $to, $locale), $locale);

        return collect($report[$this->list()] ?? [])->mapWithKeys(static fn (array $row): array => [$row['query'] => $row])->all();
    }
}
