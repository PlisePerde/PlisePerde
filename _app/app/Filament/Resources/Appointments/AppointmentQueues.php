<?php

declare(strict_types=1);

namespace App\Filament\Resources\Appointments;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Services\Localization\ShopClock;
use Illuminate\Database\Eloquent\Builder;

/**
 * The work queues of the appointment list; a "day" is the shop's day (blueprint admin-findings-fix, S-01).
 */
final class AppointmentQueues
{
    public const string WAITING = 'waiting';

    public const array NAMES = [self::WAITING, 'today', 'upcoming', 'unclosed'];

    private const array BOOKED = ['confirmed', 'rescheduled', 'in_progress'];

    /**
     * A booked visit whose time has passed and that nobody completed, cancelled or marked as a no-show.
     */
    public static function isOverdue(Appointment $appointment): bool
    {
        return in_array($appointment->status, self::BOOKED, true) && $appointment->scheduled_start_at !== null && $appointment->scheduled_start_at->isPast();
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function apply(Builder $query, string $queue): Builder
    {
        $today = app(ShopClock::class)->now()->startOfDay();
        $start = $today->utc();
        $end = $today->addDay()->utc();
        $base = $query->getQuery();

        match ($queue) {
            self::WAITING => $base->whereIn('status', [AppointmentStatus::Requested->value]),
            'today' => $base->whereIn('status', self::BOOKED)->where('scheduled_start_at', '>=', $start)->where('scheduled_start_at', '<', $end),
            'upcoming' => $base->whereIn('status', self::BOOKED)->where('scheduled_start_at', '>=', $end),
            // A visit of an earlier day that nobody closed.
            default => $base->whereIn('status', self::BOOKED)->where('scheduled_start_at', '<', $start),
        };

        return $query;
    }
}
