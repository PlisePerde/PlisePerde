<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports;

use App\Filament\Pages\SeoReport;
use App\Filament\Widgets\Reports\Support\ReportTableWidget;
use App\Services\Seo\IndexNow;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * The addresses IndexNow gave up on (a refused request, or the last allowed retry): the list stays until the address is announced
 * again, so a failure does not disappear with the retry schedule (PNL-05-0553). It does not depend on the picked period.
 */
final class IndexNowFailuresTableWidget extends ReportTableWidget
{
    protected static function reportPage(): string
    {
        return SeoReport::class;
    }

    public function table(Table $table): Table
    {
        return $this->base($table, (string) __('admin_reports.seo.indexnow_failures'))
            ->records(fn (): array => $this->memo(IndexNow::class.':failures', static fn (): array => app(IndexNow::class)->failures()))
            ->columns([
                TextColumn::make('url')->label(__('admin_reports.seo.indexnow_url'))->wrap(),
                TextColumn::make('last_status')->label(__('admin_reports.seo.indexnow_status'))->placeholder('—'),
                TextColumn::make('attempts')->label(__('admin_reports.seo.indexnow_attempts'))->alignEnd(),
                TextColumn::make('queued_at')->label(__('admin_reports.seo.indexnow_queued'))->dateTime(),
            ]);
    }
}
