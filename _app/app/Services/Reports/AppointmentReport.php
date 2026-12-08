<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\AppointmentStatus;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Appointment results of a date range (HZM-30): per kind how many were requested, held, missed or cancelled, how they ended,
 * and the share of held visits that became an order. Visits count by the day they were requested, in the shop's time zone.
 */
final readonly class AppointmentReport
{
    public function __construct(private GeneralSettings $general) {}

    /**
     * Minutes from the request to its first confirmation, the middle value of the confirmed visits of the range (CG-02).
     */
    public function medianConfirmationMinutes(CarbonImmutable $from, CarbonImmutable $to): ?int
    {
        [$start, $end] = $this->bounds($from, $to);
        $minutes = DB::table('appointments as a')->join('appointment_status_history as h', 'h.appointment_id', '=', 'a.id')
            ->where('h.to_status', AppointmentStatus::Confirmed->value)->whereBetween('a.created_at', [$start, $end])
            ->groupBy('a.id', 'a.created_at')->selectRaw('a.created_at as requested_at, min(h.created_at) as confirmed_at')->get()
            ->map(static fn (stdClass $row): int => max(0, (int) CarbonImmutable::parse((string) $row->requested_at, 'UTC')->diffInMinutes(CarbonImmutable::parse((string) $row->confirmed_at, 'UTC'))))
            ->sort()->values()->all();
        $count = count($minutes);

        return $count === 0 ? null : intdiv($minutes[intdiv($count - 1, 2)] + $minutes[intdiv($count, 2)], 2);
    }

    /**
     * The same visits by crew or by province, the busiest first; visits without one share the row with a null name (CG-03).
     *
     * @param  'team'|'province'  $dimension
     * @return list<array{name: string|null, key: string|null, requested: int, completed: int, no_show: int, cancelled: int, open: int}>
     */
    public function by(string $dimension, CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        [$table, $column, $key] = $dimension === 'team' ? ['installation_teams', 'a.installation_team_id', 'd.public_id'] : ['provinces', 'a.province_id', 'd.official_code'];
        $counts = DB::table('appointments as a')->leftJoin($table.' as d', 'd.id', '=', $column)->whereBetween('a.created_at', [$start, $end])
            ->whereIn('a.kind', config()->array('appointments.kinds'))
            ->groupBy('d.name', $key, 'a.status')->selectRaw('d.name as name, '.$key.' as row_key, a.status, count(*) as total')->get();
        $rows = [];

        foreach ($counts as $count) {
            $id = (string) ($count->row_key ?? '');
            $rows[$id] ??= ['name' => $count->name === null ? null : (string) $count->name, 'key' => $id === '' ? null : $id, 'requested' => 0, 'completed' => 0, 'no_show' => 0, 'cancelled' => 0, 'open' => 0];
            $total = (int) $count->total;
            $rows[$id]['requested'] += $total;
            $rows[$id][$this->resultOf((string) $count->status)] += $total;
        }

        $rows = array_values($rows);
        usort($rows, static fn (array $one, array $other): int => [$other['requested'], $one['name'] ?? ''] <=> [$one['requested'], $other['name'] ?? '']);

        return $rows;
    }

    /**
     * Every visit ends in exactly one of these; the rest is still open.
     *
     * @return 'completed'|'no_show'|'cancelled'|'open'
     */
    private function resultOf(string $status): string
    {
        return match (AppointmentStatus::tryFrom($status)) {
            AppointmentStatus::Completed => 'completed',
            AppointmentStatus::NoShow => 'no_show',
            AppointmentStatus::Cancelled => 'cancelled',
            default => 'open',
        };
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function bounds(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $timezone = $this->general->timezone;

        return [$from->shiftTimezone($timezone)->startOfDay()->utc(), $to->shiftTimezone($timezone)->endOfDay()->utc()];
    }

    /**
     * @return list<array{kind: string, requested: int, completed: int, no_show: int, cancelled: int, open: int, order_placed: int, no_sale: int, completed_orders: int, conversion_percent: int|null}>
     */
    public function between(CarbonImmutable $from, CarbonImmutable $to): array
    {
        [$start, $end] = $this->bounds($from, $to);
        $tally = [];

        foreach (config()->array('appointments.kinds') as $kind) {
            $tally[(string) $kind] = ['requested' => 0, 'completed' => 0, 'no_show' => 0, 'cancelled' => 0, 'order_placed' => 0, 'no_sale' => 0, 'completed_orders' => 0];
        }

        $counts = DB::table('appointments')->where('created_at', '>=', $start)->where('created_at', '<=', $end)
            ->selectRaw('kind, status, outcome, count(*) as total')->groupBy('kind', 'status', 'outcome')->get();

        foreach ($counts as $count) {
            $kind = (string) $count->kind;
            $total = (int) $count->total;

            if (! isset($tally[$kind])) {
                continue;
            }

            $tally[$kind]['requested'] += $total;

            if (in_array($count->status, ['completed', 'no_show', 'cancelled'], true)) {
                $tally[$kind][(string) $count->status] += $total;
            }

            if (in_array($count->outcome, ['order_placed', 'no_sale'], true)) {
                $tally[$kind][(string) $count->outcome] += $total;
            }

            // The rate divides completed visits by completed visits: an outcome noted on a visit still open is not in it.
            if ($count->status === 'completed' && $count->outcome === 'order_placed') {
                $tally[$kind]['completed_orders'] += $total;
            }
        }

        $rows = [];

        foreach ($tally as $kind => $numbers) {
            $rows[] = ['kind' => $kind] + $numbers + ['open' => $numbers['requested'] - $numbers['completed'] - $numbers['no_show'] - $numbers['cancelled']] + ['conversion_percent' => $numbers['completed'] > 0 ? (int) round($numbers['completed_orders'] * 100 / $numbers['completed']) : null];
        }

        return $rows;
    }
}
