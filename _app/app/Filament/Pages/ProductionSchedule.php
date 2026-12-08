<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Filament\Resources\ProductionJobs\ProductionQueues;
use App\Filament\Widgets\Lists\ProductionCapacityChartWidget;
use App\Models\ProductionJob;
use App\Models\User;
use App\Services\Localization\ShopClock;
use App\Services\Production\DeliveryRisk;
use App\Services\Production\ProductionOutlook;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Number;

/**
 * The production plan at /admin/production-schedule/ (docs/06-panels/blueprints/admin-production-schedule.md): capacity,
 * planned load and free units of the coming days. Read only; it shows no customer and no amount.
 */
final class ProductionSchedule extends Page implements HasTable
{
    use InteractsWithTable;

    #[\Override]
    protected static ?string $slug = 'production-schedule';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    #[\Override]
    protected string $view = 'filament.pages.production-schedule';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:ProductionJob');
    }

    public static function getNavigationLabel(): string
    {
        return __('production_schedule.title');
    }

    public function getTitle(): string
    {
        return __('production_schedule.title');
    }

    /**
     * Counters for the work the day rows cannot show: late, never planned, or waiting for a new day.
     *
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        $lateOrders = app(DeliveryRisk::class)->lateOrderIds();
        $counters = array_map(static function (string $queue): Action {
            $count = ProductionQueues::apply(ProductionJob::query(), $queue)->count();

            return Action::make($queue)->label(__('production_tabs.'.$queue).': '.$count)->color($count > 0 ? 'warning' : 'gray')
                ->url(ProductionJobResource::getUrl('index', ['tab' => $queue]))->visible(ProductionJobResource::canViewAny());
        }, ['overdue', 'unplanned', 'replan']);

        return [...$counters, Action::make('late')->label(__('order_ops.schedule.broken_promises').': '.count($lateOrders))->color($lateOrders === [] ? 'gray' : 'danger')
            ->url(ProductionJobResource::getUrl('index', ['filters' => ['late' => ['isActive' => true]]]))->visible(ProductionJobResource::canViewAny())];
    }

    public function getSubheading(): string
    {
        $first = array_find(app(ProductionOutlook::class)->days(config()->integer('production.schedule_days')), static fn (array $day): bool => $day['state'] === 'open' && $day['free'] > 0);

        return $first === null ? (string) __('order_ops.schedule.no_free_day') : (string) __('order_ops.schedule.first_free_day', ['date' => app(ShopClock::class)->displayDate(CarbonImmutable::parse($first['date'].' 12:00:00'), 'tr')]);
    }

    /**
     * The usual horizon and two longer ones.
     *
     * @return array<int, string>
     */
    private static function horizons(): array
    {
        $usual = config()->integer('production.schedule_days');
        $choices = [$usual, $usual * 2, $usual * 4];

        return array_combine($choices, array_map(static fn (int $days): string => (string) __('order_ops.schedule.horizon_days', ['days' => $days]), $choices));
    }

    private static function squareMetres(int $areaMm2): string
    {
        return (string) Number::format($areaMm2 / 1_000_000, maxPrecision: 2, locale: 'tr');
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(static function (array $filters): array {
                $chosen = (int) ($filters['horizon']['value'] ?? 0);

                return app(ProductionOutlook::class)->days(isset(self::horizons()[$chosen]) ? $chosen : config()->integer('production.schedule_days'));
            })
            ->filters([SelectFilter::make('horizon')->label(__('order_ops.schedule.horizon'))->options(static fn (): array => self::horizons())])
            ->columns([
                TextColumn::make('date')->label(__('production_schedule.day'))->formatStateUsing(static fn (string $state): string => app(ShopClock::class)->displayDate(CarbonImmutable::parse($state.' 12:00:00'), 'tr'))
                    ->description(static fn (array $record): string => CarbonImmutable::parse($record['date'].' 12:00:00')->settings(['locale' => 'tr'])->translatedFormat('l').($record['holiday'] === null ? '' : ' · '.$record['holiday'])),
                TextColumn::make('state')->label(__('production_schedule.state'))->badge()
                    ->formatStateUsing(static fn (string $state): string => (string) __('production_schedule.states.'.$state))
                    ->color(static fn (string $state): string => match ($state) {
                        'over' => 'danger',
                        'closed' => 'gray',
                        'full' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('used_percent')->label(__('order_ops.schedule.used'))->formatStateUsing(static fn (int $state): string => '%'.$state),
                TextColumn::make('capacity')->label(__('production_schedule.capacity')),
                TextColumn::make('planned')->label(__('production_schedule.planned')),
                TextColumn::make('free')->label(__('production_schedule.free')),
                TextColumn::make('area_planned_mm2')->label(__('queue_hints.area_planned'))->formatStateUsing(static fn (int $state, array $record): string => self::squareMetres($state).($record['area_capacity_mm2'] > 0 ? ' / '.self::squareMetres($record['area_capacity_mm2']) : '').' m²'),
                TextColumn::make('jobs')->label(__('production_schedule.jobs'))
                    ->url(static fn (array $record): ?string => $record['jobs'] > 0 && ProductionJobResource::canViewAny() ? ProductionJobResource::getUrl('index', ['filters' => ['scheduled_on' => ['date' => $record['date']]]]) : null)
                    ->color(static fn (array $record): ?string => $record['jobs'] > 0 ? 'primary' : null),
                TextColumn::make('late')->label(__('order_ops.schedule.late_column'))->badge()->color(static fn (int $state): string => $state > 0 ? 'danger' : 'gray'),
            ])
            ->paginated(false);
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [ProductionCapacityChartWidget::class];
    }
}
