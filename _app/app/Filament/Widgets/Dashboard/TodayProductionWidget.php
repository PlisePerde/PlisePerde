<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Dashboard;

use App\Enums\ProductionJobStatus;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Support\RowLookup;
use App\Filament\Widgets\Dashboard\Concerns\ShowsTableFailure;
use App\Filament\Widgets\DashboardWidgetAccess;
use App\Models\ProductionJob;
use App\Services\Localization\ShopClock;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * W4: the jobs due today, with the late and the unscheduled counts (admin-dashboard-widgets.md §6.5). `scheduled_date` is the day a job
 * must be finished (URT-25) and a calendar date of the shop, so it is compared with the shop's today and never converted to UTC.
 * No price, customer name, phone or address is read, so the workshop is the main reader.
 */
final class TodayProductionWidget extends TableWidget
{
    use ShowsTableFailure;

    private const int ROWS = 10;

    private const array OPEN = [ProductionJobStatus::Queued, ProductionJobStatus::Scheduled, ProductionJobStatus::InProgress, ProductionJobStatus::Rework];

    #[\Override]
    protected static ?int $sort = 5;

    #[\Override]
    protected int|string|array $columnSpan = 2;

    public static function canView(): bool
    {
        return DashboardWidgetAccess::allows('View:TodayProductionWidget');
    }

    public function table(Table $table): Table
    {
        $today = app(ShopClock::class)->today();

        return $table
            ->stackedOnMobile()
            ->heading(__('admin_dashboard.production.heading'))
            ->description($this->summary($today))
            ->query(fn (): Builder => ProductionJob::query()
                ->select(['production_jobs.id', 'public_id', 'order_id', 'order_item_id', 'status', 'capacity_units', 'scheduled_date'])
                ->addSelect([
                    'order_number' => RowLookup::value('orders', 'order_number', 'production_jobs', 'order_id'),
                    'product_title' => RowLookup::value('order_items', 'product_title_snapshot', 'production_jobs', 'order_item_id'),
                    'width_mm' => RowLookup::value('order_items', 'width_mm', 'production_jobs', 'order_item_id'),
                    'height_mm' => RowLookup::value('order_items', 'height_mm', 'production_jobs', 'order_item_id'),
                ])
                ->where('scheduled_date', $today)
                ->where('status', '<>', ProductionJobStatus::Cancelled->value)
                // The work that cannot wait first: rework, then what is on the bench, then what is still to start.
                ->orderByRaw('case status when ? then 0 when ? then 1 when ? then 2 when ? then 3 else 4 end', [
                    ProductionJobStatus::Rework->value, ProductionJobStatus::InProgress->value, ProductionJobStatus::Scheduled->value, ProductionJobStatus::Queued->value,
                ])
                ->orderBy('production_jobs.id')
                ->limit(self::ROWS))
            ->columns([
                TextColumn::make('order_number')->label(__('admin_dashboard.production.order')),
                TextColumn::make('product_title')->label(__('admin_dashboard.production.product')),
                TextColumn::make('size')->label(__('admin_dashboard.production.size'))
                    ->state(static fn (ProductionJob $record): string => $record->getAttribute('width_mm') === null ? '—' : $record->getAttribute('width_mm').'×'.$record->getAttribute('height_mm').' mm'),
                TextColumn::make('capacity_units')->label(__('admin_dashboard.production.quantity')),
                TextColumn::make('status')->label(__('admin_dashboard.production.status'))->badge()
                    ->state(static fn (ProductionJob $record): string => __('admin_dashboard.production_status.'.$record->status->value))
                    ->color(static fn (ProductionJob $record): string => match ($record->status) {
                        ProductionJobStatus::InProgress => 'primary',
                        ProductionJobStatus::Done => 'info',
                        ProductionJobStatus::Rework => 'danger',
                        ProductionJobStatus::QcPassed => 'success',
                        default => 'gray',
                    }),
            ])
            ->headerActions([
                Action::make('late')->label(__('order_ops.trend.late_jobs'))->color('danger')
                    ->url(static fn (): string => ProductionJobResource::getUrl('index', ['filters' => ['late' => ['isActive' => true]]]))
                    ->visible(static fn (): bool => ProductionJobResource::canViewAny()),
                Action::make('all')->label(__('admin_dashboard.all'))->color('gray')->url(static fn (): string => ProductionJobResource::getUrl('index'))
                    ->visible(static fn (): bool => ProductionJobResource::canViewAny()),
            ])
            ->recordUrl(static fn (ProductionJob $record): ?string => Auth::user()?->can('view', $record) ? ProductionJobResource::getUrl('view', ['record' => $record]) : null)
            ->paginated(false)
            ->poll('60s.visible')
            ->emptyStateHeading(fn (): string => $this->emptyOrFailedHeading((string) __('admin_dashboard.production.empty')));
    }

    /**
     * "Planned today: N · Late: M · Unscheduled: K" from one query (spec B-10).
     */
    private function summary(string $today): string
    {
        $open = array_map(static fn (ProductionJobStatus $status): string => $status->value, self::OPEN);
        $marks = implode(',', array_fill(0, count($open), '?'));
        $row = DB::table('production_jobs')->selectRaw(
            "coalesce(sum(case when scheduled_date = ? and status <> ? then 1 else 0 end), 0) as planned,
             coalesce(sum(case when scheduled_date < ? and status in ({$marks}) then 1 else 0 end), 0) as late,
             coalesce(sum(case when scheduled_date is null and status = ? then 1 else 0 end), 0) as unscheduled",
            [$today, ProductionJobStatus::Cancelled->value, $today, ...$open, ProductionJobStatus::Queued->value],
        )->first();

        return __('admin_dashboard.production.summary', ['planned' => (int) ($row->planned ?? 0), 'late' => (int) ($row->late ?? 0), 'unscheduled' => (int) ($row->unscheduled ?? 0)]);
    }
}
