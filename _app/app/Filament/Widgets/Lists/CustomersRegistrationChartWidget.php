<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Support\ShopDayRange;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use App\Models\Customer;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;

/**
 * Customers who signed up per shop day of the last weeks, above the customer list. A count only: no name, e-mail or phone is read.
 */
final class CustomersRegistrationChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return CustomerResource::canViewAny();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.customers.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.customers.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.charts.new_customers.series');
    }

    protected function chartType(): string
    {
        return 'line';
    }

    protected function categories(): array
    {
        [$from, $to] = $this->listPeriod();
        [$start, $end] = ShopDayRange::bounds($from, $to);
        $timezone = app(GeneralSettings::class)->timezone;
        $perDay = [];

        foreach (Customer::query()->whereBetween('created_at', [$start, $end])->pluck('created_at') as $createdAt) {
            $day = CarbonImmutable::parse($createdAt)->setTimezone($timezone)->toDateString();
            $perDay[$day] = ($perDay[$day] ?? 0) + 1;
        }

        $format = config()->string('regional.date_format');
        $series = [];

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $series[$day->format($format)] = $perDay[$day->toDateString()] ?? 0;
        }

        return $series;
    }
}
