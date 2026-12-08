<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Where each booked visit sits on the team calendar: its shop-time start and end, every hour row it covers on its day, and
 * whether the same team has another visit at the same time. For the proportional block it also gives the minutes it shows on
 * its day, its offset inside the first hour and the lane it takes beside visits that overlap it in the same column.
 */
final class CalendarSpans
{
    private const int ASSUMED_MINUTES = 60;

    private const int MIN_VISIBLE_MINUTES = 15;

    /**
     * @param  Collection<int, Appointment>  $appointments  with a scheduled start
     * @param  bool  $byTeam  one column per team (day view of all teams): only visits of the same team share a column
     * @return array<int, array{start: CarbonImmutable, end: CarbonImmutable, hours: non-empty-list<int>, conflict: bool, minutes: int, offset: int, lane: int, lanes: int}> by appointment id
     */
    public function of(Collection $appointments, string $timezone, bool $byTeam = false): array
    {
        $times = [];

        foreach ($appointments as $appointment) {
            $start = CarbonImmutable::parse($appointment->scheduled_start_at)->setTimezone($timezone);
            $end = $appointment->scheduled_end_at === null ? $start->addMinutes(self::ASSUMED_MINUTES) : CarbonImmutable::parse($appointment->scheduled_end_at)->setTimezone($timezone);
            $times[$appointment->id] = [$start, $end];
        }

        $conflicts = $this->conflicting($appointments, $times);
        $spans = [];

        foreach ($times as $id => [$start, $end]) {
            $last = $end->greaterThan($start) ? $end->subMinute() : $start;
            // A visit running past midnight stays on the day it starts.
            $lastHour = $last->isSameDay($start) ? max($start->hour, $last->hour) : 23;
            $visible = $last->isSameDay($start) ? $end : $start->endOfDay()->addSecond();
            $spans[$id] = [
                'start' => $start, 'end' => $end, 'hours' => range($start->hour, $lastHour), 'conflict' => isset($conflicts[$id]),
                'minutes' => max(self::MIN_VISIBLE_MINUTES, (int) $start->diffInMinutes($visible, true)), 'offset' => $start->minute, 'lane' => 0, 'lanes' => 1,
            ];
        }

        foreach ($this->lanes($spans, $appointments, $byTeam) as $id => $placement) {
            $spans[$id] = $placement + $spans[$id];
        }

        return $spans;
    }

    /**
     * Side-by-side lanes: visits that overlap in one column split its width, so none hides another.
     *
     * @param  array<int, array{start: CarbonImmutable, minutes: int}>  $spans
     * @param  Collection<int, Appointment>  $appointments
     * @return array<int, array{lane: int, lanes: int}>
     */
    private function lanes(array $spans, Collection $appointments, bool $byTeam): array
    {
        $columns = [];

        foreach ($appointments as $appointment) {
            $columns[$spans[$appointment->id]['start']->toDateString().'|'.($byTeam ? (int) $appointment->installation_team_id : 0)][] = $appointment->id;
        }

        $placed = [];

        foreach ($columns as $ids) {
            usort($ids, static fn (int $a, int $b): int => $spans[$a]['start'] <=> $spans[$b]['start'] ?: $a <=> $b);
            $cluster = [];
            $clusterEnd = null;
            $laneEnds = [];

            foreach ($ids as $id) {
                $start = $spans[$id]['start'];
                $end = $start->addMinutes($spans[$id]['minutes']);

                if ($clusterEnd !== null && $start->greaterThanOrEqualTo($clusterEnd)) {
                    $placed = $this->closeCluster($placed, $cluster, count($laneEnds));
                    [$cluster, $clusterEnd, $laneEnds] = [[], null, []];
                }

                $lane = 0;

                while (isset($laneEnds[$lane]) && $laneEnds[$lane]->greaterThan($start)) {
                    $lane++;
                }

                $laneEnds[$lane] = $end;
                $cluster[$id] = $lane;
                $clusterEnd = $clusterEnd === null || $end->greaterThan($clusterEnd) ? $end : $clusterEnd;
            }

            $placed = $this->closeCluster($placed, $cluster, count($laneEnds));
        }

        return $placed;
    }

    /**
     * @param  array<int, array{lane: int, lanes: int}>  $placed
     * @param  array<int, int>  $cluster  lane by appointment id
     * @return array<int, array{lane: int, lanes: int}>
     */
    private function closeCluster(array $placed, array $cluster, int $lanes): array
    {
        foreach ($cluster as $id => $lane) {
            $placed[$id] = ['lane' => $lane, 'lanes' => max(1, $lanes)];
        }

        return $placed;
    }

    /**
     * @param  Collection<int, Appointment>  $appointments
     * @param  array<int, array{CarbonImmutable, CarbonImmutable}>  $times  start and end by appointment id
     * @return array<int, true> ids that share some of their time with another visit of their team
     */
    private function conflicting(Collection $appointments, array $times): array
    {
        $conflicts = [];

        foreach ($appointments->whereNotNull('installation_team_id')->groupBy('installation_team_id') as $visits) {
            $ids = $visits->map(static fn (Appointment $visit): int => $visit->id)->values()->all();

            foreach ($ids as $index => $id) {
                foreach (array_slice($ids, $index + 1) as $other) {
                    if ($times[$id][0]->lessThan($times[$other][1]) && $times[$other][0]->lessThan($times[$id][1])) {
                        $conflicts[$id] = true;
                        $conflicts[$other] = true;
                    }
                }
            }
        }

        return $conflicts;
    }
}
