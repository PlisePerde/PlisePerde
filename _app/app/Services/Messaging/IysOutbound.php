<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Contracts\IysProvider;
use App\Data\Messaging\IysResult;
use App\Services\Privacy\ConsentProofPurger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;
use Throwable;

/**
 * Hands the permission events queued in `iys_sync_jobs` to the İYS, oldest first (IYS-12). A grant is `pending` here until
 * the İYS has it, and the send gate does not let commercial messages go to a pending address (IYS-15). A temporary failure
 * is tried again on the `iys.retry_minutes` schedule; after the last try the event is marked failed and shows up for staff.
 */
final readonly class IysOutbound
{
    public function __construct(private IysProviders $providers) {}

    /**
     * @return array{sent: int, retried: int, failed: int}
     */
    public function run(int $limit = 200): array
    {
        $result = ['sent' => 0, 'retried' => 0, 'failed' => 0];
        $provider = $this->providers->active();

        if (! $provider instanceof IysProvider) {
            return $result;
        }

        $this->queueUnsent($limit);

        $jobs = DB::table('iys_sync_jobs as j')->join('consents as c', 'c.id', '=', 'j.consent_id')
            ->where('j.direction', 'outbound')->where('j.status', 'pending')->where('j.next_attempt_at', '<=', now())
            ->orderBy('j.id')->limit($limit)
            ->get(['j.id as job_id', 'j.attempts', 'c.id as consent_id', 'c.recipient_key', 'c.channel', 'c.action', 'c.occurred_at']);

        foreach ($jobs as $job) {
            $outcome = $this->deliver($provider, $job);
            $result[$outcome]++;
        }

        return $result;
    }

    /**
     * Events still waiting after the legal deadline of `iys.sync_deadline_business_days` working days (IYS-12).
     */
    public function overdueCount(): int
    {
        $deadline = now()->subWeekdays(config()->integer('iys.sync_deadline_business_days'));

        return DB::table('iys_sync_jobs')->where('direction', 'outbound')->where('status', 'pending')->where('created_at', '<', $deadline)->count();
    }

    /**
     * Permissions written while the İYS was off are queued once it is on, newest state of each address and channel only, so no
     * local grant passes the gate without the İYS knowing it (IYS-14).
     */
    private function queueUnsent(int $limit): void
    {
        $latest = DB::table('consents')->selectRaw('max(id)')->where('purpose', 'marketing')->groupBy('recipient_key', 'channel');
        $ids = DB::table('consents')->whereIn('id', $latest)->where('iys_sync_status', 'not_applicable')
            ->whereIn('channel', array_keys(config()->array('iys.api.types')))->where('recipient_key', 'not like', ConsentProofPurger::MARKER_PREFIX.'%')
            ->orderBy('id')->limit($limit)->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(static function () use ($id): void {
                DB::table('consents')->where('id', $id)->update(['iys_sync_status' => 'pending']);
                DB::table('iys_sync_jobs')->insert(['consent_id' => $id, 'direction' => 'outbound', 'status' => 'pending', 'next_attempt_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            });
        }
    }

    /**
     * @return 'sent'|'retried'|'failed'
     */
    private function deliver(IysProvider $provider, stdClass $job): string
    {
        if (! $this->claim($job)) {
            return 'retried';
        }

        try {
            $sent = $this->send($provider, $job);
        } catch (Throwable $exception) {
            report($exception);

            return 'retried';
        }

        return $this->settle($job, $sent);
    }

    /**
     * Leases the job: pushing `next_attempt_at` forward makes a concurrent run skip it, and a crashed run is retried after the lease.
     */
    private function claim(stdClass $job): bool
    {
        return DB::table('iys_sync_jobs')->where('id', $job->job_id)->where('status', 'pending')->where('next_attempt_at', '<=', now())
            ->update(['next_attempt_at' => now()->addMinutes(config()->integer('iys.lease_minutes', 10)), 'updated_at' => now()]) === 1;
    }

    private function send(IysProvider $provider, stdClass $job): IysResult
    {
        return $provider->send((string) $job->recipient_key, (string) $job->channel, (string) $job->action, Carbon::parse((string) $job->occurred_at), 'consent-'.$job->consent_id);
    }

    /**
     * @return 'sent'|'retried'|'failed'
     */
    private function settle(stdClass $job, IysResult $sent): string
    {
        $attempts = (int) $job->attempts + 1;
        $now = now();

        if ($sent->accepted) {
            DB::transaction(function () use ($job, $sent, $attempts, $now): void {
                DB::table('iys_sync_jobs')->where('id', $job->job_id)->update(['status' => 'done', 'attempts' => $attempts, 'last_error_code' => null, 'completed_at' => $now, 'updated_at' => $now]);
                DB::table('consents')->where('id', $job->consent_id)->update(['iys_sync_status' => 'synced', 'iys_synced_at' => $now, 'iys_reference' => $sent->reference]);
            });

            return 'sent';
        }

        /** @var list<int> $waits */
        $waits = config('iys.retry_minutes');

        if ($sent->retryable && $attempts <= count($waits)) {
            DB::table('iys_sync_jobs')->where('id', $job->job_id)->update(['attempts' => $attempts, 'last_error_code' => $sent->errorCode, 'next_attempt_at' => $now->copy()->addMinutes($waits[$attempts - 1]), 'updated_at' => $now]);

            return 'retried';
        }

        DB::transaction(function () use ($job, $sent, $attempts, $now): void {
            DB::table('iys_sync_jobs')->where('id', $job->job_id)->update(['status' => 'failed', 'attempts' => $attempts, 'last_error_code' => $sent->errorCode, 'completed_at' => $now, 'updated_at' => $now]);
            DB::table('consents')->where('id', $job->consent_id)->update(['iys_sync_status' => 'failed']);
        });

        return 'failed';
    }
}
