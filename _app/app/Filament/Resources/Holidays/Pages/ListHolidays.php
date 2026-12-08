<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Pages;

use App\Data\Reconciliation\Difference;
use App\Filament\Resources\Holidays\Actions\BulkHolidayAction;
use App\Filament\Resources\Holidays\HolidayResource;
use App\Services\Reconciliation\Checks\HolidayCalendarCheck;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListHolidays extends ListRecords
{
    #[\Override]
    protected static string $resource = HolidayResource::class;

    /**
     * The same finding the daily report makes, shown where the days are entered.
     */
    #[\Override]
    public function getSubheading(): ?string
    {
        $missing = array_map(static fn (Difference $difference): string => str_replace('year:', '', $difference->subjectKey), app(HolidayCalendarCheck::class)->differences());

        return $missing === [] ? null : (string) __('holiday_list.missing_years', ['years' => implode(', ', $missing)]);
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make(), BulkHolidayAction::make()];
    }
}
