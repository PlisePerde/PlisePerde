<?php

declare(strict_types=1);

namespace App\Services\Services;

use App\Services\Localization\ShopClock;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The booked visits a team still has ahead of it, from the start of the shop's day.
 */
final readonly class TeamCommitments
{
    public function __construct(private ShopClock $clock) {}

    public function upcoming(int $teamId): int
    {
        return $this->query($teamId)->count();
    }

    /**
     * The most visits booked on one coming day of the shop's calendar; a lower daily capacity would be over on that day.
     */
    public function busiestDay(int $teamId): int
    {
        $perDay = $this->query($teamId)->pluck('scheduled_start_at')->countBy(fn (mixed $start): string => $this->clock->displayDate($start.' UTC', 'tr'));

        return (int) ($perDay->max() ?? 0);
    }

    private function query(int $teamId): Builder
    {
        return DB::table('appointments')->where('installation_team_id', $teamId)->whereIn('status', config()->array('appointments.busy_statuses'))
            ->where('scheduled_start_at', '>=', $this->clock->now()->startOfDay()->utc());
    }
}
