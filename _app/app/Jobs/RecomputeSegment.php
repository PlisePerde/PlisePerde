<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\QueueName;
use App\Models\User;
use App\Services\Segments\SegmentComputer;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Rebuilds a segment's member list in the background, so a large customer base cannot time out the panel request.
 * The staff member who asked is told the result through a panel notification; only one run per segment is queued at a time.
 */
final class RecomputeSegment implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly int $segmentId, public readonly int $userId)
    {
        $this->onQueue(QueueName::Low->value);
    }

    public function uniqueId(): string
    {
        return (string) $this->segmentId;
    }

    /**
     * Growing waits before another attempt (queues-scheduler, "Geri cekilme").
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(SegmentComputer $computer): void
    {
        $count = $computer->compute($this->segmentId);
        $user = User::query()->find($this->userId);

        if ($user instanceof User) {
            Notification::make()->title(trans_choice('segments.recomputed', $count, ['count' => $count]))->success()->sendToDatabase($user);
        }
    }

    public function failed(Throwable $exception): void
    {
        $user = User::query()->find($this->userId);

        if ($user instanceof User) {
            Notification::make()->title(__('segments_job.failed'))->danger()->sendToDatabase($user);
        }
    }
}
