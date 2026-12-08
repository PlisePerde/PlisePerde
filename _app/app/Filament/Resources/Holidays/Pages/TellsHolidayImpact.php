<?php

declare(strict_types=1);

namespace App\Filament\Resources\Holidays\Pages;

use App\Filament\Resources\Appointments\AppointmentResource;
use App\Filament\Resources\ProductionJobs\ProductionJobResource;
use App\Models\Holiday;
use App\Services\Production\HolidayImpact;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * After a closed day is saved, says what already sits on it, with the lists where staff can move it.
 */
trait TellsHolidayImpact
{
    private function tellImpact(Holiday $holiday): void
    {
        $warning = app(HolidayImpact::class)->warning((string) $holiday->holiday_date->toDateString(), $holiday->affects_installation, $holiday->affects_production);

        if ($warning === null) {
            return;
        }

        Notification::make()->warning()->persistent()->title($warning)->actions(array_values(array_filter([
            AppointmentResource::canViewAny() ? Action::make('visits')->label(__('order_ops.holiday.visits'))->link()->url(AppointmentResource::getUrl('index')) : null,
            ProductionJobResource::canViewAny() ? Action::make('jobs')->label(__('order_ops.holiday.jobs'))->link()->url(ProductionJobResource::getUrl('index')) : null,
        ])))->send();
    }
}
