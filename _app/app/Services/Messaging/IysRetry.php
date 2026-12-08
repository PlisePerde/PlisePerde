<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Puts reports the İYS refused back in the sending queue once what stopped them is fixed. An event the same address has since
 * replaced stays failed: sending an old grant after a later refusal would register a permission that was taken back (IYS-14).
 */
final readonly class IysRetry
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  list<int>  $jobIds
     * @return array{queued: int, superseded: int}
     */
    public function retry(array $jobIds, string $reason, User $actor): array
    {
        return DB::transaction(function () use ($jobIds, $reason, $actor): array {
            $jobs = DB::table('iys_sync_jobs as j')->join('consents as c', 'c.id', '=', 'j.consent_id')
                ->whereIn('j.id', $jobIds)->where('j.direction', 'outbound')->where('j.status', 'failed')->lockForUpdate()
                ->get(['j.id', 'c.id as consent_id', 'c.recipient_key', 'c.channel', 'c.purpose', 'c.occurred_at']);
            $superseded = $jobs->filter($this->isReplaced(...));
            $current = $jobs->reject($this->isReplaced(...));

            if ($current->isNotEmpty()) {
                DB::table('iys_sync_jobs')->whereIn('id', $current->pluck('id')->all())->update(['status' => 'pending', 'attempts' => 0, 'last_error_code' => null, 'next_attempt_at' => now(), 'completed_at' => null, 'updated_at' => now()]);
                DB::table('consents')->whereIn('id', $current->pluck('consent_id')->all())->update(['iys_sync_status' => 'pending']);
                $this->audit->record('marketing', 'iys_retry', 'İYS reports queued again', ['jobs' => $current->count(), 'reason' => trim($reason)], null, $actor);
            }

            return ['queued' => $current->count(), 'superseded' => $superseded->count()];
        });
    }

    /**
     * Whether the same address and channel have a newer permission event.
     */
    private function isReplaced(stdClass $job): bool
    {
        return DB::table('consents')->where('recipient_key', $job->recipient_key)->where('channel', $job->channel)->where('purpose', $job->purpose)
            ->where(static fn (Builder $newer): Builder => $newer->where('occurred_at', '>', $job->occurred_at)
                ->orWhere(static fn (Builder $same): Builder => $same->where('occurred_at', $job->occurred_at)->where('id', '>', $job->consent_id)))
            ->exists();
    }
}
