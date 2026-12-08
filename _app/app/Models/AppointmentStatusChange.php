<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Localization\ShopClock;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One status change of an appointment: who, when, why (HZM-22). Rows are never edited.
 *
 * @property int $id
 * @property int $appointment_id
 * @property string|null $from_status
 * @property string $to_status
 * @property string $actor_type
 * @property int|null $actor_id
 * @property string|null $reason
 * @property Carbon $created_at
 * @property Carbon|null $from_start_at
 * @property Carbon|null $to_start_at
 * @property int|null $from_team_id
 * @property int|null $to_team_id
 */
#[Fillable(['appointment_id', 'from_status', 'to_status', 'actor_type', 'actor_id', 'reason', 'created_at', 'from_start_at', 'to_start_at', 'from_team_id', 'to_team_id'])]
final class AppointmentStatusChange extends Model
{
    public const null UPDATED_AT = null;

    #[\Override]
    protected $table = 'appointment_status_history';

    protected function casts(): array
    {
        return ['created_at' => 'datetime', 'from_start_at' => 'datetime', 'to_start_at' => 'datetime'];
    }

    /**
     * "old time, old team → new time, new team" for a change that moved the visit; null for a plain status change.
     */
    public function scheduleChangeText(): ?string
    {
        if ($this->from_start_at === null && $this->to_start_at === null && $this->from_team_id === null && $this->to_team_id === null) {
            return null;
        }

        return $this->describe($this->from_start_at, $this->from_team_id).' → '.$this->describe($this->to_start_at, $this->to_team_id);
    }

    private function describe(?CarbonInterface $start, ?int $teamId): string
    {
        $time = $start instanceof CarbonInterface ? app(ShopClock::class)->panelDateTime($start) : (string) __('appointment_infolist.no_time');
        $team = $teamId === null ? (string) __('appointment_infolist.no_team') : (string) (InstallationTeam::query()->whereKey($teamId)->value('name') ?? $teamId);

        return $time.', '.$team;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
