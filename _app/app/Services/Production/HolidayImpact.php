<?php

declare(strict_types=1);

namespace App\Services\Production;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\ProductionJob;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;

/**
 * What a closed day collides with: booked visits and planned production jobs on it. Nothing is moved or cancelled here; staff
 * are told so they can.
 */
final readonly class HolidayImpact
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * @param  string  $date  Y-m-d, the shop's calendar day
     * @return array{visits: int, jobs: int}
     */
    public function of(string $date, bool $affectsInstallation, bool $affectsProduction): array
    {
        $day = CarbonImmutable::parse($date, $this->general->timezone);

        return [
            'visits' => $affectsInstallation ? Appointment::query()->whereIn('status', [AppointmentStatus::Confirmed->value, AppointmentStatus::Rescheduled->value])
                ->whereBetween('scheduled_start_at', [$day->startOfDay()->utc(), $day->endOfDay()->utc()])->count() : 0,
            'jobs' => $affectsProduction ? ProductionJob::query()->whereDate('scheduled_date', $day->toDateString())->whereNull('completed_at')->whereNull('cancelled_at')->count() : 0,
        ];
    }

    /**
     * @return string|null the warning staff read; null when nothing collides
     */
    public function warning(string $date, bool $affectsInstallation, bool $affectsProduction): ?string
    {
        $impact = $this->of($date, $affectsInstallation, $affectsProduction);

        return $impact['visits'] + $impact['jobs'] === 0 ? null : (string) __('order_ops.holiday.impact', $impact);
    }
}
