<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Reports\Support;

use App\Enums\SalesDateBasis;
use App\Filament\Support\PanelMoney;
use App\Services\Localization\MoneyFormatter;
use App\Services\Reports\ReportMemo;
use App\Services\Reports\ReportPeriod;
use App\Services\Reports\SalesReport;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Pages\Page;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * What every report widget shares: the page filters, the period they carry, the access of the page it belongs to and one
 * calculation per request. A widget is a Livewire component with an endpoint of its own, so the page's permission is checked
 * again here on every request: hiding the widget on the page does not protect it.
 */
trait ReadsReportPeriod
{
    use InteractsWithPageFilters;

    protected static bool $isDiscovered = false;

    protected static ?bool $isLazyLoaded = false;

    /**
     * The report page that owns the widget; its `canAccess()` decides who may see the widget.
     *
     * @return class-string<Page>
     */
    abstract protected static function reportPage(): string;

    public static function canView(): bool
    {
        return static::reportPage()::canAccess();
    }

    public function boot(): void
    {
        abort_unless(static::canView(), 403);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null null when the filters are not a usable range
     */
    protected function period(): ?array
    {
        return ReportPeriod::of($this->pageFilters ?? []);
    }

    /**
     * The figures of the picked range, calculated once per request however many widgets of the page ask for them.
     *
     * @template TValue
     *
     * @param  Closure(CarbonImmutable, CarbonImmutable): TValue  $resolve
     * @return TValue|null null when the range is unusable
     */
    protected function remember(string $report, Closure $resolve, string $variant = ''): mixed
    {
        $period = $this->period();

        if ($period === null) {
            return null;
        }

        return app(ReportMemo::class)->remember(implode('|', [$report, $variant, $this->dateBasis()->value, $period[0]->toDateString(), $period[1]->toDateString()]), static fn (): mixed => $resolve(...$period));
    }

    /**
     * A figure that does not depend on the period (the SEO audit), calculated once per request.
     *
     * @template TValue
     *
     * @param  Closure(): TValue  $resolve
     * @return TValue
     */
    protected function memo(string $key, Closure $resolve): mixed
    {
        return app(ReportMemo::class)->remember($key, $resolve);
    }

    /**
     * Which day a sale is written on (the sales report's own filter; other report pages keep the order day).
     */
    protected function dateBasis(): SalesDateBasis
    {
        return SalesDateBasis::fromFilter($this->pageFilters['basis'] ?? null);
    }

    /**
     * The sales figures of the picked range on the picked date basis.
     */
    protected function salesReport(): mixed
    {
        $basis = $this->dateBasis();

        return $this->remember(SalesReport::class, static fn (CarbonImmutable $from, CarbonImmutable $to): array => app(SalesReport::class)->between($from, $to, basis: $basis));
    }

    /**
     * The figures of a report service (`between($from, $to)`) for the picked range.
     *
     * @param  class-string  $service
     */
    protected function report(string $service): mixed
    {
        return $this->remember($service, static fn (CarbonImmutable $from, CarbonImmutable $to): mixed => app($service)->between($from, $to));
    }

    protected function money(int $minor, string $currency): string
    {
        return app(MoneyFormatter::class)->formatMinor($minor, $currency, app()->getLocale());
    }

    /**
     * An amount in a report table (TRK-33, TRK-34); stat cards keep the display format of money().
     */
    protected function tableMoney(int $minor, string $currency): string
    {
        return PanelMoney::format($minor, $currency);
    }
}
