<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists\Support;

use App\Filament\Widgets\DashboardWidgetAccess;
use App\Services\Localization\ShopClock;
use Carbon\CarbonImmutable;
use Filament\Support\Components\Attributes\Unexposed;

/**
 * What the small charts above a list screen share: the permissions that decide who sees them (Filament's default is "everybody",
 * and a widget is a component with an endpoint of its own, so every request checks again and no figure is read without them) and
 * the fixed range they look at, the last `dashboard.list_chart_days` shop days ending today.
 */
trait ReadsListPeriod
{
    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    /**
     * Whether the viewer may see the list the chart belongs to (its resource's `canViewAny()` or its page's `canAccess()`), and for
     * money also `view_prices`: {@see self::holdsPrices()}.
     */
    abstract protected static function listAllowed(): bool;

    public static function canView(): bool
    {
        return static::listAllowed();
    }

    protected static function holdsPrices(): bool
    {
        return DashboardWidgetAccess::allows('view_prices');
    }

    #[Unexposed]
    public function boot(): void
    {
        abort_unless(static::canView(), 403);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function listPeriod(): array
    {
        $today = CarbonImmutable::parse(app(ShopClock::class)->today());

        return [$today->subDays(config()->integer('dashboard.list_chart_days') - 1), $today];
    }

    protected function periodVariant(): string
    {
        return implode(':', array_map(static fn (CarbonImmutable $day): string => $day->toDateString(), $this->listPeriod()));
    }
}
