<?php

declare(strict_types=1);

namespace App\Filament\Widgets\Lists;

use App\Filament\Pages\AddressReport;
use App\Filament\Widgets\Lists\Support\ListCategoryChart;
use App\Services\Cache\RequestMemo;
use App\Services\Routing\AddressReport as AddressRows;

/**
 * The addresses an editor has to look at (broken, moved or removed links, reserved names) by kind, above the address report.
 */
final class AddressProblemsChartWidget extends ListCategoryChart
{
    protected static function listAllowed(): bool
    {
        return AddressReport::canAccess();
    }

    public function getHeading(): string
    {
        return __('admin_dashboard.lists.address_problems.heading');
    }

    protected function emptyText(): string
    {
        return __('admin_dashboard.lists.address_problems.empty');
    }

    protected function seriesLabel(): string
    {
        return __('admin_dashboard.lists.address_problems.series');
    }

    protected function chartType(): string
    {
        return 'bar';
    }

    protected function cacheVariant(): string
    {
        return 'now';
    }

    protected function categories(): array
    {
        /** @var array<string, array{type: string}> $rows */
        $rows = app(RequestMemo::class)->remember('address-report:rows', static fn (): array => app(AddressRows::class)->rows());
        $counts = array_count_values(array_column($rows, 'type'));
        arsort($counts);
        $named = [];

        foreach ($counts as $type => $count) {
            $named[(string) __('admin_urls.report.types.'.$type)] = $count;
        }

        return $named;
    }
}
