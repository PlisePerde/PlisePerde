<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Services\Localization\ShopClock;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Booked visits per installation team, today and in the running week, counted on shop days and with the same statuses that
 * make a team busy (docs/06-panels/blueprints/admin-appointments.md, AP-02).
 */
final class TeamLoad
{
    /** @var array{today: array<int, int>, week: array<int, int>}|null */
    private ?array $counts = null;

    public function __construct(private readonly GeneralSettings $general, private readonly ShopClock $clock) {}

    public function today(int $teamId): int
    {
        return $this->counts()['today'][$teamId] ?? 0;
    }

    public function week(int $teamId): int
    {
        return $this->counts()['week'][$teamId] ?? 0;
    }

    /**
     * One query per period for the whole list.
     *
     * @return array{today: array<int, int>, week: array<int, int>}
     */
    private function counts(): array
    {
        if ($this->counts !== null) {
            return $this->counts;
        }

        $day = CarbonImmutable::parse($this->clock->today(), $this->general->timezone);
        $monday = $day->startOfWeek(CarbonImmutable::MONDAY);

        return $this->counts = ['today' => $this->between($day, $day->addDay()), 'week' => $this->between($monday, $monday->addWeek())];
    }

    /**
     * @return array<int, int>
     */
    private function between(CarbonImmutable $from, CarbonImmutable $until): array
    {
        $rows = DB::table('appointments')->whereNotNull('installation_team_id')->whereIn('status', config()->array('appointments.busy_statuses'))
            ->where('scheduled_start_at', '>=', $from->utc())->where('scheduled_start_at', '<', $until->utc())
            ->groupBy('installation_team_id')->selectRaw('installation_team_id, count(*) as total')->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row->installation_team_id] = (int) $row->total;
        }

        return $counts;
    }
}
