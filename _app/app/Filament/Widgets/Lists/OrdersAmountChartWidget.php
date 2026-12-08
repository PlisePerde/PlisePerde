<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use App\Services\Regions\BaseCurrency;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The total of the sold orders per shop day of the last weeks, in the base currency (orders in another currency are not added in).
 * Money: only for those who may see prices.
 */
final class OrdersAmountChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return OrderResource::canViewAny() && self::holdsPrices();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.orders_amount.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.orders_amount.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.orders_amount.series');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function currencyCode(): string
    {
        return app(BaseCurrency::class)->code();
    }

    protected function categories(): array
    {
        [$from, $to] = $this->listPeriod();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $timezone = app(GeneralSettings::class)->timezone;
        $perDay = [];
        $orders = DB::table('orders')->whereBetween('created_at', [$start, $end])->whereIn('status', OrderStatus::soldValues())->where('currency_code', $this->currencyCode())->get(['created_at', 'total_minor']);

        foreach ($orders as $order) {
            $day = CarbonImmutable::parse((string) $order->created_at, 'UTC')->setTimezone($timezone)->toDateString();
            $perDay[$day] = ($perDay[$day] ?? 0) + (int) $order->total_minor;
        }

        $format = config()->string('regional.date_format');
        $series = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $series[$day->format($format)] = $perDay[$day->toDateString()] ?? 0;
        }

        return $series;
    }
}
