<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Filament\Support\AddressHolderLink;
use App\Filament\Widgets\Lists\AddressCustomersProvinceChartWidget;
use App\Filament\Widgets\Lists\AddressOrdersProvinceChartWidget;
use App\Filament\Widgets\Lists\AddressProblemsChartWidget;
use App\Models\User;
use App\Services\Cache\RequestMemo;
use App\Services\Routing\AddressReport as AddressRows;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * The address report (docs/06-panels/blueprints/admin-urls.md §3): slug conflicts and links to old addresses. Read only.
 */
final class AddressReport extends Page implements HasTable
{
    use InteractsWithTable;

    #[\Override]
    protected static ?string $slug = 'address-report';

    #[\Override]
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->can('ViewAny:AddressReport');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin_urls.report.title');
    }

    public function getTitle(): string
    {
        return __('admin_urls.report.title');
    }

    /**
     * Scanning every text is not free, so the menu shows a count that is a few minutes old at most.
     */
    public static function getNavigationBadge(): ?string
    {
        if (! self::canAccess()) {
            return null;
        }

        $count = (int) Cache::remember('address-report:count', now()->addMinutes(config()->integer('panel_limits.address_report.badge_cache_minutes')), static fn (): int => count(self::rows()));

        return $count === 0 ? null : (string) $count;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    /**
     * The table, both filters and the count read the same rows, so the scan runs once per request.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function rows(): array
    {
        /** @var array<string, array<string, mixed>> */
        return app(RequestMemo::class)->remember('address-report:rows', static fn (): array => app(AddressRows::class)->rows());
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(static function (?string $search, int $page, int $recordsPerPage, array $filters): LengthAwarePaginator {
                $rows = collect(self::rows());

                foreach (['type', 'locale'] as $filter) {
                    $value = $filters[$filter]['value'] ?? null;
                    $rows = filled($value) ? $rows->where($filter, $value) : $rows;
                }

                if (filled($search)) {
                    $rows = $rows->filter(static fn (array $row): bool => str_contains($row['address'], $search) || mb_stripos($row['holder'], $search) !== false);
                }

                return new LengthAwarePaginator($rows->forPage($page, $recordsPerPage)->all(), $rows->count(), $recordsPerPage, $page);
            })
            ->searchable()
            ->filters([
                SelectFilter::make('type')->label(__('admin_urls.report.type'))->options(static fn (): array => collect(self::rows())->pluck('type')->unique()->mapWithKeys(static fn (string $type): array => [$type => (string) __('admin_urls.report.types.'.$type)])->all()),
                SelectFilter::make('locale')->label(__('admin_urls.report.locale'))->options(static fn (): array => collect(self::rows())->pluck('locale', 'locale')->all()),
            ])
            ->recordActions([
                Action::make('open')->label(__('order_ops.links.open'))
                    ->visible(static fn (array $record): bool => AddressHolderLink::url($record['holder_type'], $record['holder_id']) !== null)
                    ->url(static fn (array $record): ?string => AddressHolderLink::url($record['holder_type'], $record['holder_id'])),
            ])
            ->columns([
                TextColumn::make('type')->label(__('admin_urls.report.type'))->badge()->formatStateUsing(static fn (string $state): string => (string) __('admin_urls.report.types.'.$state)),
                TextColumn::make('locale')->label(__('admin_urls.report.locale')),
                TextColumn::make('address')->label(__('admin_urls.report.address'))->wrap(),
                TextColumn::make('holder')->label(__('admin_urls.report.holder'))->wrap(),
                TextColumn::make('detail')->label(__('admin_urls.report.detail'))->wrap(),
            ])
            ->emptyStateHeading(__('admin_urls.report.empty'))
            ->emptyStateDescription(__('order_ops.links.scope'));
    }

    /**
     * @return array<class-string>
     */
    protected function getHeaderWidgets(): array
    {
        return [AddressProblemsChartWidget::class, AddressOrdersProvinceChartWidget::class, AddressCustomersProvinceChartWidget::class];
    }
}
