<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Filament\Resources\NotFoundHits\NotFoundHitResource;
use App\Filament\Widgets\Dashboard\Concerns\ShowsTableFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\NotFoundHit;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * W11: the unresolved addresses that visitors (not bots) reach most often and that do not exist (admin-dashboard-widgets.md §6.12).
 * Redirects are made in the not-found report itself; this widget only points at the worst ones.
 */
final class TopNotFoundWidget extends TableWidget
{
    use ShowsTableFailure;

    private const int ROWS = 10;

    #[\Override]
    protected static ?int $sort = 10;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:TopNotFoundWidget');
    }

    public function table(Table $table): Table
    {
        $zone = app(GeneralSettings::class)->timezone;

        return $table
            ->stackedOnMobile()
            ->heading(__('admin_dashboard.not_found.heading'))
            ->query(fn (): Builder => NotFoundHit::query()
                ->select(['id', 'path', 'hit_count', 'last_seen_at', 'last_referrer_host'])
                ->whereNull('resolved_at')
                ->where('hit_count', '>', 0)
                ->orderByDesc('hit_count')
                ->orderByDesc('last_seen_at')
                ->orderByDesc('id')
                ->limit(self::ROWS))
            ->columns([
                TextColumn::make('path')->label(__('admin_dashboard.not_found.path'))->wrap()->limit(80),
                TextColumn::make('hit_count')->label(__('admin_dashboard.not_found.hits'))->state(static fn (NotFoundHit $record): int => (int) $record->hit_count),
                TextColumn::make('last_referrer_host')->label(__('admin_dashboard.not_found.referrer'))->placeholder('—'),
                TextColumn::make('last_seen_at')->label(__('admin_dashboard.not_found.last_seen'))->since($zone),
            ])
            ->recordUrl(static fn (NotFoundHit $record): ?string => NotFoundHitResource::canViewAny() ? NotFoundHitResource::getUrl('index', ['search' => (string) $record->path]) : null)
            ->headerActions([
                Action::make('all')->label(__('admin_dashboard.see_all'))->color('gray')->url(NotFoundHitResource::getUrl('index'))->visible(NotFoundHitResource::canViewAny()),
            ])
            ->paginated(false)
            ->poll('60s.visible')
            ->emptyStateHeading(fn (): string => $this->emptyOrFailedHeading((string) __('admin_dashboard.not_found.empty')));
    }
}
