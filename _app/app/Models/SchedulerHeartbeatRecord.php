<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The last run of one scheduled task (`scheduler_heartbeats`); the durable twin of the cache heartbeat.
 *
 * @property string $task_key
 * @property CarbonImmutable $last_started_at
 * @property CarbonImmutable|null $last_finished_at
 * @property string $last_status
 * @property int|null $last_duration_ms
 */
#[Fillable(['task_key', 'last_started_at', 'last_finished_at', 'last_status', 'last_duration_ms'])]
final class SchedulerHeartbeatRecord extends Model
{
    #[\Override]
    protected $table = 'scheduler_heartbeats';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['last_started_at' => 'immutable_datetime', 'last_finished_at' => 'immutable_datetime', 'last_duration_ms' => 'integer'];
    }
}
